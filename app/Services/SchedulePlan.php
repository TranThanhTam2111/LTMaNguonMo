<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Notifications\TeachingScheduleCreated;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchedulePlan
{
    public const SLOT_FIELDS = ['day_of_week', 'start_period', 'end_period', 'start_time', 'end_time', 'room'];

    public static function generate(array $slot, string $type, string $startsOn, int $total, array $excluded): array
    {
        $periods = TeachingPeriods::TIMES[$type];
        $rows = [];
        for ($date = CarbonImmutable::parse($startsOn); $total > 0; $date = $date->addDay()) {
            $day = $date->toDateString();
            if ((int) $slot['day_of_week'] !== $date->dayOfWeekIso + 1 || in_array($day, $excluded, true)) {
                continue;
            }

            $count = min($total, $slot['end_period'] - $slot['start_period'] + 1);
            $slot['end_period'] = $slot['start_period'] + $count - 1;
            $slot['end_time'] = $periods[$slot['end_period']]['end'];
            $rows[] = $slot + ['session_date' => $day];
            $total -= $count;
        }

        return $rows;
    }

    public static function checkAssignment(Schedule $schedule, array $data): void
    {
        if (((int) $data['class_id'] !== (int) $schedule->class_id
            || (int) $data['subject_id'] !== (int) $schedule->subject_id)
            && CourseOffering::current()->where($schedule->only(['class_id', 'subject_id']))->exists()) {
            throw ValidationException::withMessages([
                'class_id' => 'Lịch đã gắn với lớp học phần. Hãy hủy lớp trước khi đổi lớp hoặc môn.',
            ]);
        }
    }

    public function save(?Schedule $schedule, array $data): void
    {
        $slot = Arr::only($data, self::SLOT_FIELDS);
        $sessions = self::generate($slot, $data['type'], $data['starts_on'], $data['total_periods'], $data['excluded_dates']);
        DB::transaction(function () use ($schedule, $data, $sessions): void {
            DB::table('schedule_days')->orderBy('day_of_week')->lockForUpdate()->get();
            $isNew = $schedule === null;
            if ($isNew) {
                $schedule = new Schedule;
            } else {
                $schedule = Schedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
                self::checkAssignment($schedule, $data);
                $sessions = $this->preserveMakeups($schedule, $data, $sessions);
            }
            $data['ends_on'] = $sessions[array_key_last($sessions)]['session_date'];
            $components = Schedule::where('class_id', $data['class_id'])->where('subject_id', $data['subject_id'])
                ->when($schedule->exists, fn ($query) => $query->whereKeyNot($schedule->id))
                ->whereNotNull('semester')->get(['type', 'component_credits', 'semester']);
            if ($components->contains(fn ($row) => $row->semester !== $data['semester'])) {
                throw ValidationException::withMessages(['semester' => 'Các phần học của cùng lớp học phần phải cùng học kỳ.']);
            }
            if ($components->contains('type', $data['type'])) {
                throw ValidationException::withMessages(['type' => 'Lớp đã có lịch cho phần học này trong học kỳ. Hãy chỉnh sửa lịch đó.']);
            }
            $creditLimit = DB::table('subjects')->where('id', $data['subject_id'])->value('credits');
            if ($components->sum('component_credits') + $data['component_credits'] > $creditLimit) {
                throw ValidationException::withMessages(['component_credits' => 'Tổng tín chỉ lý thuyết và thực hành vượt số tín chỉ của môn.']);
            }
            $existing = $schedule->sessions()->get()->keyBy('session_date');
            $booked = DB::table('schedule_sessions as session')->join('schedules as schedule', 'schedule.id', '=', 'session.schedule_id')
                ->whereIn('session.schedule_id', Schedule::reservingResources()->select('schedules.id'))
                ->whereBetween('session.session_date', [$sessions[0]['session_date'], $data['ends_on']])
                ->when($schedule->exists, fn ($query) => $query->where('schedule.id', '!=', $schedule->id))
                ->where(fn ($query) => $query->where('schedule.teacher_id', $data['teacher_id'])
                    ->orWhere('schedule.class_id', $data['class_id'])
                    ->orWhereIn('session.room', array_unique(array_column($sessions, 'room'))))
                ->get(['session.*', 'schedule.teacher_id', 'schedule.class_id'])->groupBy('session_date');
            $legacy = Schedule::reservingResources()->whereNull('starts_on')
                ->when($schedule->exists, fn ($query) => $query->whereKeyNot($schedule->id))
                ->with('secondSlot')->get()->toBase()->flatMap->weeklyLessons()->groupBy('day_of_week');
            foreach ($sessions as $session) {
                $this->checkConflicts($session, $data, $booked->get($session['session_date'], collect()));
                $this->checkConflicts($session, $data, $legacy->get($session['day_of_week'], collect()));
            }

            $indexed = array_column($sessions, null, 'session_date');
            $used = DB::table('student_attendances')->whereIn('schedule_session_id', $existing->pluck('id'))
                ->distinct()->pluck('schedule_session_id')->flip();
            foreach ($existing as $date => $prior) {
                if (! $used->has($prior->id)) {
                    continue;
                }
                $replacement = $indexed[$date] ?? null;
                if ($replacement === null || (int) $prior->start_period !== (int) $replacement['start_period']
                    || (int) $prior->end_period !== (int) $replacement['end_period']
                    || (int) $schedule->class_id !== (int) $data['class_id']
                    || (int) $schedule->subject_id !== (int) $data['subject_id']
                    || $schedule->semester !== $data['semester']) {
                    throw ValidationException::withMessages(['starts_on' => 'Lịch mới thay đổi buổi đã điểm danh. Hãy giữ nguyên buổi đó.']);
                }
            }

            SchoolClass::lockForUpdate()->findOrFail($data['class_id']);
            $pair = Arr::only($data, ['class_id', 'subject_id']);
            $previous = CourseOffering::current()->where($pair)->lockForUpdate()->first();
            if ($previous?->status === CourseOffering::CANCELLED) {
                $previous->forceFill(['is_current' => null])->save();
                (new CourseOffering($pair))->forceFill(['registration_semester' => $data['semester']])->save();
            } elseif ($previous && $previous->registration_semester !== $data['semester']) {
                if ($previous->registration_semester !== null && $previous->occupied()->exists()) {
                    throw ValidationException::withMessages(['semester' => 'Không thể đổi học kỳ khi đã có sinh viên đăng ký.']);
                }
                $previous->forceFill(['registration_semester' => $data['semester']])->save();
            }
            $schedule->fill($data)->save();
            $schedule->secondSlot()->delete();

            $schedule->sessions()->whereNotIn('session_date', array_keys($indexed))->delete();
            foreach (array_chunk($sessions, 500) as $batch) {
                $schedule->sessions()->upsert(array_map(
                    fn ($row) => $row + ['schedule_id' => $schedule->id],
                    $batch,
                ), ['schedule_id', 'session_date'], self::SLOT_FIELDS);
            }

            if ($isNew || $schedule->wasChanged('teacher_id')) {
                $schedule->load(['teacher.user', 'schoolClass', 'subject']);
                $schedule->teacher->user->notify(new TeachingScheduleCreated($schedule, $sessions[0]));
            }
        }, 3);
    }

    private function preserveMakeups(Schedule $schedule, array $data, array $sessions): array
    {
        $makeups = $schedule->sessions()->whereHas('approvedMakeup')->with('approvedMakeup')->get();
        if ($makeups->isEmpty()) {
            return $sessions;
        }

        $indexed = array_column($sessions, null, 'session_date');
        foreach ($makeups as $session) {
            $proposal = $session->approvedMakeup;
            $original = $indexed[$proposal->original_date] ?? null;
            if ($original === null || isset($indexed[$session->session_date])
                || (int) $original['start_period'] !== (int) $proposal->original_start_period
                || (int) $original['end_period'] !== (int) $proposal->original_end_period
                || (int) $data['teacher_id'] !== (int) $schedule->teacher_id
                || (int) $data['class_id'] !== (int) $schedule->class_id
                || (int) $data['subject_id'] !== (int) $schedule->subject_id
                || $data['type'] !== $schedule->type || $data['semester'] !== $schedule->semester) {
                throw ValidationException::withMessages(['starts_on' => 'Thay đổi này ảnh hưởng đến buổi dạy bù đã duyệt.']);
            }

            unset($indexed[$proposal->original_date]);
            $indexed[$session->session_date] = $session->only([...self::SLOT_FIELDS, 'session_date']);
        }

        ksort($indexed);

        return array_values($indexed);
    }

    private function checkConflicts(array $session, array $data, iterable $booked): void
    {
        foreach ($booked as $slot) {
            if (($slot->start_period > $session['end_period'] || $slot->end_period < $session['start_period'])
                && (substr($slot->start_time, 0, 5) >= substr($session['end_time'], 0, 5)
                    || substr($slot->end_time, 0, 5) <= substr($session['start_time'], 0, 5))) {
                continue;
            }
            if (mb_strtoupper(trim($slot->room)) === $session['room']) {
                throw ValidationException::withMessages(['room' => "Phòng {$session['room']} bị trùng vào {$session['session_date']}."]);
            }
            if ((int) $slot->teacher_id === (int) $data['teacher_id'] || (int) $slot->class_id === (int) $data['class_id']) {
                throw ValidationException::withMessages(['start_period' => "Giảng viên hoặc lớp bị trùng lịch vào {$session['session_date']}."]);
            }
        }
    }
}
