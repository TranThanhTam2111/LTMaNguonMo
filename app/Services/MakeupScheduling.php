<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\MakeupRequest;
use App\Models\Schedule;
use App\Models\ScheduleSession;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\StudentNotice;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MakeupScheduling
{
    public const SEARCH_DAYS = 14;

    public function suggestions(ScheduleSession $session): array
    {
        return $this->availableSlots($session, $this->courseOffering($session->schedule));
    }

    public function submit(ScheduleSession $session, int $teacherId, array $data): void
    {
        DB::transaction(function () use ($session, $teacherId, $data): void {
            $this->lockCalendar();
            $session = ScheduleSession::findOrFail($session->id);
            abort_unless((int) $session->schedule->teacher_id === $teacherId, 404);
            $offering = $this->courseOffering($session->schedule, lock: true);
            $this->checkOriginal($session);
            if (MakeupRequest::where('schedule_session_id', $session->id)->whereIn('status', ['pending', 'approved'])->exists()) {
                throw ValidationException::withMessages(['slot' => 'Buổi này đã có yêu cầu đang chờ hoặc đã được duyệt.']);
            }

            $slot = $this->pickSlot($session, $offering, $data['slot']);
            $proposal = new MakeupRequest;
            $proposal->forceFill([
                'schedule_session_id' => $session->id,
                'teacher_id' => $teacherId,
                'original_date' => $session->session_date,
                'original_start_period' => $session->start_period,
                'original_end_period' => $session->end_period,
                'makeup_date' => $slot['session_date'],
                'start_period' => $slot['start_period'],
                'end_period' => $slot['end_period'],
                'room' => $slot['room'],
                'reason' => $data['reason'],
            ])->save();
        }, 3);
    }

    public function decide(MakeupRequest $proposal, string $decision): void
    {
        DB::transaction(function () use ($proposal, $decision): void {
            $this->lockCalendar();
            $proposal = MakeupRequest::lockForUpdate()->findOrFail($proposal->id);
            if ($proposal->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Yêu cầu này đã được xử lý.']);
            }
            if ($decision === 'rejected') {
                $proposal->forceFill(['status' => $decision])->save();

                return;
            }

            $session = $proposal->session;
            $schedule = Schedule::lockForUpdate()->findOrFail($session->schedule_id);
            $session->setRelation('schedule', $schedule);
            $offering = $this->courseOffering($schedule, lock: true);
            $this->checkOriginal($session);
            if ((int) $schedule->teacher_id !== (int) $proposal->teacher_id
                || $session->session_date !== $proposal->original_date
                || (int) $session->start_period !== (int) $proposal->original_start_period
                || (int) $session->end_period !== (int) $proposal->original_end_period
                || $session->room !== $proposal->room) {
                throw ValidationException::withMessages(['decision' => 'Buổi gốc đã thay đổi. Hãy từ chối yêu cầu này và đề nghị giảng viên gửi lại.']);
            }

            $slot = $this->pickSlot($session, $offering, $proposal->makeup_date.'|'.$proposal->start_period, 'decision');
            $session->forceFill($slot)->save();
            $schedule->forceFill(['ends_on' => $schedule->sessions()->max('session_date')])->save();
            $proposal->forceFill(['status' => $decision])->save();

            $original = CarbonImmutable::parse($proposal->original_date)->format('d/m/Y');
            $makeup = CarbonImmutable::parse($proposal->makeup_date)->format('d/m/Y');
            $notice = new StudentNotice;
            $notice->notice_type = 'makeup';
            $notice->courseOffering()->associate($offering);
            $notice->title = 'Lịch học bù: '.$schedule->subject->subject_name;
            $notice->body = "Buổi ngày {$original} (tiết {$proposal->original_start_period}–{$proposal->original_end_period}) được nghỉ.\n"
                ."Học bù ngày {$makeup}, tiết {$proposal->start_period}–{$proposal->end_period}, phòng {$proposal->room}.";
            $notice->published_at = now();
            $notice->save();
        }, 3);
    }

    private function lockCalendar(): void
    {
        DB::table('schedule_days')->orderBy('day_of_week')->lockForUpdate()->get();
    }

    private function courseOffering(Schedule $schedule, bool $lock = false): CourseOffering
    {
        if ($lock) {
            SchoolClass::lockForUpdate()->findOrFail($schedule->class_id);
        }

        $offering = CourseOffering::where('class_id', $schedule->class_id)
            ->where('subject_id', $schedule->subject_id)->where('status', CourseOffering::OPENED)->first();
        if ($offering === null) {
            throw ValidationException::withMessages(['slot' => 'Lớp học phần chưa mở hoặc đã bị hủy.']);
        }

        return $offering;
    }

    private function checkOriginal(ScheduleSession $session): void
    {
        $start = CarbonImmutable::parse($session->session_date.' '.$session->start_time, 'Asia/Ho_Chi_Minh');
        if ($start->isPast() || DB::table('student_attendances')->where('schedule_session_id', $session->id)->exists()) {
            throw ValidationException::withMessages(['slot' => 'Chỉ được xin nghỉ cho buổi chưa bắt đầu và chưa điểm danh.']);
        }
    }

    private function pickSlot(ScheduleSession $session, CourseOffering $offering, string $key, string $field = 'slot'): array
    {
        $slot = $this->availableSlots($session, $offering)[$key] ?? null;
        if ($slot === null) {
            throw ValidationException::withMessages([$field => 'Buổi dạy bù không còn trống cho giảng viên, phòng hoặc toàn bộ sinh viên.']);
        }

        return $slot;
    }

    private function availableSlots(ScheduleSession $session, CourseOffering $offering): array
    {
        $this->checkOriginal($session);
        $schedule = $session->schedule;
        $start = CarbonImmutable::parse($session->session_date)->addDay();
        $last = $start->addDays(self::SEARCH_DAYS - 1);
        $room = $session->room;
        $roster = StudentEnrollment::query()->active()->select('student_id')->whereHas('student')
            ->where(fn (Builder $members) => $members->where('course_offering_id', $offering->id)
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('course_offering_id')
                    ->where('subject_id', $offering->subject_id)
                    ->whereHas('student', fn (Builder $student) => $student->where('class_id', $offering->class_id))));
        $busy = Schedule::reservingResources()->where(fn (Builder $query) => $query
            ->where('teacher_id', $schedule->teacher_id)
            ->orWhere('class_id', $schedule->class_id)
            ->orWhereExists(StudentEnrollment::query()->active()->selectRaw('1')->whereIn('student_id', $roster)
                ->whereColumn('student_enrollments.subject_id', 'schedules.subject_id')
                ->where(fn (Builder $targets) => $targets
                    ->whereHas('courseOffering', fn (Builder $other) => $other
                        ->where('status', '!=', CourseOffering::CANCELLED)
                        ->whereColumn('course_offerings.class_id', 'schedules.class_id'))
                    ->orWhere(fn (Builder $legacy) => $legacy->whereNull('course_offering_id')
                        ->whereHas('student', fn (Builder $student) => $student->whereColumn('students.class_id', 'schedules.class_id'))))));
        $dated = ScheduleSession::where(fn ($query) => $query->whereIn('schedule_id', (clone $busy)->select('id'))
            ->orWhere(fn ($rooms) => $rooms->whereIn('schedule_id', Schedule::reservingResources()->select('id'))
                ->whereRaw('UPPER(TRIM(room)) = ?', [strtoupper(trim($room))])))
            ->whereBetween('session_date', [$start->toDateString(), $last->toDateString()])->get()->groupBy('session_date');
        $legacy = Schedule::reservingResources()->whereNull('starts_on')->with('secondSlot')->get()->toBase()
            ->flatMap->weeklyLessons()->groupBy('day_of_week');
        $busyIds = $busy->whereNull('starts_on')->pluck('id')->flip();
        $existingDates = $schedule->sessions()->pluck('session_date')->flip();
        $periods = TeachingPeriods::TIMES[$schedule->type ?? 'theory'] ?? TeachingPeriods::TIMES['theory'];
        $length = $session->end_period - $session->start_period + 1;
        $slots = [];

        for ($date = $start; $date <= $last; $date = $date->addDay()) {
            $day = $date->toDateString();
            if ($existingDates->has($day) || in_array($day, $schedule->excluded_dates ?? [], true)) {
                continue;
            }
            $weekday = $date->dayOfWeekIso + 1;
            $booked = $dated->get($day, collect())->concat($legacy->get($weekday, collect())
                ->filter(fn (Schedule $lesson) => $busyIds->has($lesson->id)
                    || strtoupper(trim($lesson->room)) === strtoupper(trim($room))));
            foreach ($periods as $first => $period) {
                $end = $first + $length - 1;
                $endPeriod = $periods[$end] ?? null;
                if ($endPeriod === null || $period['session'] !== $endPeriod['session']) {
                    continue;
                }
                if ($booked->contains(fn ($other) => (int) $other->start_period <= $end && (int) $other->end_period >= $first
                    || substr($other->start_time, 0, 5) < $endPeriod['end'] && substr($other->end_time, 0, 5) > $period['start'])) {
                    continue;
                }

                $slots[$day.'|'.$first] = [
                    'session_date' => $day, 'day_of_week' => $weekday, 'start_period' => $first, 'end_period' => $end,
                    'start_time' => $period['start'], 'end_time' => $endPeriod['end'], 'room' => $room,
                ];
            }
        }

        return $slots;
    }
}
