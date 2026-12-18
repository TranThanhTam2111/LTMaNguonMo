<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentQueue
{
    public function register(Student $student, int $subject, ?int $class = null): StudentEnrollment
    {
        return DB::transaction(function () use ($student, $subject, $class): StudentEnrollment {
            DB::table('schedule_days')->orderBy('day_of_week')->sharedLock()->get();
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);
            $class ??= $student->class_id;
            SchoolClass::query()->lockForUpdate()->findOrFail($class);
            abort_unless(Schedule::withoutGlobalScope('active')->availableTo($student)
                ->where('class_id', $class)->where('subject_id', $subject)->exists(), 404);
            $offering = $this->lockOffering($class, $subject);
            if ($offering->status === CourseOffering::CANCELLED) {
                throw ValidationException::withMessages(['enrollment' => 'Lớp học phần đã hủy.']);
            }

            $existing = $student->enrollments()->where('subject_id', $subject)->lockForUpdate()->first();

            if ($existing && $existing->course_offering_id === $offering->id && $existing->status !== StudentEnrollment::CANCELLED) {
                return $existing;
            }

            if ($existing?->status === StudentEnrollment::APPROVED
                && $existing->course_offering_id !== null
                && $existing->courseOffering?->status !== CourseOffering::CANCELLED) {
                throw ValidationException::withMessages(['enrollment' => 'Bạn đã đăng ký môn này ở lớp học phần khác.']);
            }

            if ($offering->capacity !== null && $offering->occupied()->count() >= $offering->capacity) {
                throw ValidationException::withMessages(['enrollment' => 'Lớp đã đầy. Bạn có thể đăng ký lại khi có chỗ trống.']);
            }

            $conflicts = $this->conflicts($student, $offering);
            if ($conflicts) {
                throw ValidationException::withMessages(['enrollment' => $conflicts[$class.':'.$subject]]);
            }

            $offering->increment('last_position');
            $enrollment = $existing ?? $student->enrollments()->make(['subject_id' => $subject]);
            $enrollment->courseOffering()->associate($offering);
            $enrollment->queue_position = $offering->last_position;
            $enrollment->status = StudentEnrollment::APPROVED;
            $enrollment->save();
            EnrollmentNotices::publish($offering, $student->id);

            return $enrollment;
        }, 3);
    }

    public function cancel(StudentEnrollment $enrollment): void
    {
        $offeringReference = $enrollment->courseOffering;
        DB::transaction(function () use ($enrollment, $offeringReference): void {
            $offering = $offeringReference === null
                ? null
                : $this->lockOffering($offeringReference->class_id, $offeringReference->subject_id);
            $current = StudentEnrollment::query()->lockForUpdate()->findOrFail($enrollment->id);

            if ($current->course_offering_id !== $offering?->id
                || $current->status === StudentEnrollment::CANCELLED
                || $offering?->status === CourseOffering::CANCELLED) {
                throw ValidationException::withMessages(['status' => 'Trạng thái đăng ký đã thay đổi. Vui lòng tải lại trang.']);
            }

            if ($offering?->status === CourseOffering::OPENED) {
                throw ValidationException::withMessages(['status' => 'Lớp đã được duyệt mở. Bạn không thể hủy đăng ký.']);
            }

            $current->update(['status' => StudentEnrollment::CANCELLED]);
            if ($offering) {
                DB::table('student_notices')->where('notice_type', 'enrollment')
                    ->where('course_offering_id', $offering->id)->where('student_id', $current->student_id)
                    ->update(['deleted_at' => now()]);
            }
        }, 3);
    }

    public function configure(int $class, int $subject, ?int $capacity, ?string $semester = null, ?int $scheduleId = null): void
    {
        DB::transaction(function () use ($class, $subject, $capacity, $semester, $scheduleId): void {
            DB::table('schedule_days')->orderBy('day_of_week')->sharedLock()->get();
            $this->checkSchedule($class, $subject, $scheduleId);
            $planned = Schedule::where('class_id', $class)->where('subject_id', $subject)->max('semester');
            if ($planned !== null && $semester !== null && $semester !== $planned) {
                throw ValidationException::withMessages(['registration_semester' => 'Học kỳ phải khớp với lịch giảng dạy.']);
            }
            $semester = $planned ?? $semester;
            $offering = $this->lockOffering($class, $subject);
            if ($offering->status === CourseOffering::CANCELLED) {
                throw ValidationException::withMessages(['status' => 'Lớp đã hủy.']);
            }
            if ($capacity !== null && $capacity < $offering->occupied()->count()) {
                throw ValidationException::withMessages(['capacity' => 'Sĩ số tối đa không được thấp hơn số chỗ đang giữ.']);
            }

            $offering->update(['minimum_enrollment' => CourseOffering::MINIMUM_ENROLLMENT, 'capacity' => $capacity]);
            if ($semester !== null) {
                $offering->forceFill(['registration_semester' => $semester])->save();
            }
        }, 3);
    }

    /** @return array<string, list<string>> Conflicts grouped by class_id:subject_id. */
    public function conflicts(Student $student, ?CourseOffering $target = null): array
    {
        $registered = Schedule::registeredBy($student)->reservingResources()->pluck('id');
        if ($registered->isEmpty()) {
            return [];
        }

        $targets = Schedule::availableTo($student)->reservingResources()
            ->when($target, fn ($query) => $query->where($target->only(['class_id', 'subject_id'])));
        $rows = DB::query()->fromSub($this->slots(), 'busy')
            ->joinSub($this->slots(), 'candidate', function ($join) {
                $join->on('candidate.day_of_week', '=', 'busy.day_of_week')
                    ->on('candidate.subject_id', '!=', 'busy.subject_id')
                    ->on('candidate.semester', '=', 'busy.semester')
                    ->where(fn ($overlap) => $overlap
                        ->where(fn ($periods) => $periods->whereColumn('candidate.start_period', '<=', 'busy.end_period')
                            ->whereColumn('candidate.end_period', '>=', 'busy.start_period'))
                        ->orWhere(fn ($times) => $times->whereColumn('candidate.start_time', '<', 'busy.end_time')
                            ->whereColumn('candidate.end_time', '>', 'busy.start_time')))
                    ->where(fn ($date) => $date->whereNull('candidate.session_date')
                        ->orWhereNull('busy.session_date')
                        ->orWhereColumn('candidate.session_date', 'busy.session_date'));
            })
            ->join('subjects', 'subjects.id', '=', 'busy.subject_id')
            ->whereIn('busy.schedule_id', $registered)
            ->whereIn('candidate.schedule_id', $targets->select('schedules.id'))
            ->select('candidate.class_id', 'candidate.subject_id', 'subjects.subject_name', 'busy.day_of_week',
                'busy.start_period', 'busy.end_period', 'candidate.start_period as first', 'candidate.end_period as last',
                'busy.start_time', 'busy.end_time', 'candidate.start_time as opens', 'candidate.end_time as closes')
            ->distinct()->orderBy('busy.day_of_week')->orderBy('busy.start_period')->get();

        $messages = [];
        foreach ($rows as $row) {
            $day = $row->day_of_week == 8 ? 'Chủ nhật' : 'Thứ '.$row->day_of_week;
            $start = max($row->start_period, $row->first);
            $end = min($row->end_period, $row->last);
            $periods = $start == $end ? $start : $start.'–'.$end;
            $range = $start <= $end ? "tiết $periods"
                : substr(max($row->start_time, $row->opens), 0, 5).'–'.substr(min($row->end_time, $row->closes), 0, 5);
            $message = "Trùng lịch với môn {$row->subject_name} · $day, $range";
            $messages[$row->class_id.':'.$row->subject_id][$message] = $message;
        }

        return array_map('array_values', $messages);
    }

    private function slots(): \Illuminate\Database\Query\Builder
    {
        // Use actual sessions (including makeups) for dated schedules, weekly slots for legacy schedules.
        $base = DB::table('schedules as s')->whereNull('s.cancelled_at')
            ->leftJoin('course_offerings as o', fn ($join) => $join->on('o.class_id', '=', 's.class_id')
                ->on('o.subject_id', '=', 's.subject_id')->where('o.is_current', true))
            ->select('s.id as schedule_id', 's.class_id', 's.subject_id')
            ->selectRaw('COALESCE(o.registration_semester, s.semester, ?) as semester', [config('academic.registration_semester')]);
        $weekly = (clone $base)->whereNull('s.starts_on')->selectRaw('NULL AS session_date');

        return $base->whereNotNull('s.starts_on')->join('schedule_sessions as b', 'b.schedule_id', '=', 's.id')
            ->addSelect('b.session_date', 'b.day_of_week', 'b.start_period', 'b.end_period', 'b.start_time', 'b.end_time')
            ->unionAll((clone $weekly)->addSelect('s.day_of_week', 's.start_period', 's.end_period', 's.start_time', 's.end_time'))
            ->unionAll($weekly->join('schedule_weekly_slots as w', 'w.schedule_id', '=', 's.id')
                ->addSelect('w.day_of_week', 'w.start_period', 'w.end_period', 'w.start_time', 'w.end_time'));
    }

    private function checkSchedule(int $class, int $subject, ?int $scheduleId): void
    {
        if ($scheduleId !== null && $scheduleId !== (int) Schedule::where('class_id', $class)
            ->where('subject_id', $subject)->max('id')) {
            throw ValidationException::withMessages(['status' => 'Lịch lớp đã thay đổi. Vui lòng tải lại trang.']);
        }
    }

    public function decide(int $class, int $subject, string $status, ?int $scheduleId = null): void
    {
        DB::transaction(function () use ($class, $subject, $status, $scheduleId): void {
            DB::table('schedule_days')->orderBy('day_of_week')->lockForUpdate()->get();
            // Attendance and grade submissions lock the schedule before writing.
            if ($status === CourseOffering::CANCELLED) {
                Schedule::where('class_id', $class)->where('subject_id', $subject)
                    ->orderBy('id')->lockForUpdate()->get(['id']);
            }
            $this->checkSchedule($class, $subject, $scheduleId);
            $offering = $this->lockOffering($class, $subject);
            if ($status === CourseOffering::CANCELLED) {
                $reason = OfferingCancellation::reasons([$offering->id])[$offering->id] ?? null;
                if ($reason !== null) {
                    throw ValidationException::withMessages(['status' => $reason]);
                }
                Schedule::where('class_id', $class)->where('subject_id', $subject)
                    ->update(['cancelled_at' => now()]);
            }
            if ($status === CourseOffering::OPENED) {
                if ($offering->status !== CourseOffering::COLLECTING || ! $this->hasSchedule($class, $subject)) {
                    throw ValidationException::withMessages(['status' => 'Lớp không còn ở trạng thái có thể duyệt mở.']);
                }
                if ($offering->occupied()->count() < CourseOffering::MINIMUM_ENROLLMENT) {
                    throw ValidationException::withMessages(['status' => 'Chưa đủ số sinh viên tối thiểu để mở lớp.']);
                }
            }

            $offering->update(['status' => $status]);
            if ($offering->wasChanged('status')) {
                EnrollmentNotices::publish($offering);
            }
        }, 3);
    }

    private function lockOffering(int $class, int $subject): CourseOffering
    {
        SchoolClass::query()->lockForUpdate()->findOrFail($class);
        $offering = CourseOffering::current()->where('class_id', $class)->where('subject_id', $subject)->first();
        if ($offering !== null) {
            return $offering;
        }

        abort_unless($this->hasSchedule($class, $subject), 404);

        $offering = new CourseOffering(['class_id' => $class, 'subject_id' => $subject]);
        $offering->registration_semester = Schedule::where('class_id', $class)->where('subject_id', $subject)->max('semester');
        $offering->save();

        return $offering;
    }

    private function hasSchedule(int $class, int $subject): bool
    {
        return Schedule::where('class_id', $class)->where('subject_id', $subject)->exists();
    }
}
