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

            $this->validateRegistration($student, $offering);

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

    private function validateRegistration(Student $student, CourseOffering $offering): void
    {
        $subject = $offering->subject;
        $defaultSemester = config('academic.registration_semester');
        $semester = $offering->registration_semester ?? $defaultSemester;
        $registered = $student->enrollments()->active()->where('subject_id', '!=', $offering->subject_id)
            ->whereHas('courseOffering', fn ($query) => $query
                ->where('status', '!=', CourseOffering::CANCELLED)
                ->whereRaw('COALESCE(registration_semester, ?) = ?', [$defaultSemester, $semester]));
        $registeredOfferings = $registered->select('course_offering_id');
        $slots = DB::table('schedules')->whereNull('cancelled_at')->whereNull('starts_on')
            ->select('class_id', 'subject_id', 'day_of_week', 'start_period', 'end_period')
            ->selectRaw('NULL AS session_date')
            ->unionAll(DB::table('schedule_sessions as session')
                ->join('schedules', 'schedules.id', '=', 'session.schedule_id')
                ->whereNull('schedules.cancelled_at')
                ->select('schedules.class_id', 'schedules.subject_id', 'session.day_of_week',
                    'session.start_period', 'session.end_period', 'session.session_date'));
        $conflict = DB::query()->fromSub(clone $slots, 'registered_schedule')
            ->join('course_offerings as registered_offering', function ($join): void {
                $join->on('registered_offering.class_id', '=', 'registered_schedule.class_id')
                    ->on('registered_offering.subject_id', '=', 'registered_schedule.subject_id');
            })
            ->joinSub($slots, 'target', function ($join): void {
                $join->on('target.day_of_week', '=', 'registered_schedule.day_of_week')
                    ->on('target.start_period', '<=', 'registered_schedule.end_period')
                    ->on('target.end_period', '>=', 'registered_schedule.start_period')
                    ->where(fn ($date) => $date->whereNull('target.session_date')
                        ->orWhereNull('registered_schedule.session_date')
                        ->orWhereColumn('target.session_date', 'registered_schedule.session_date'));
            })
            ->whereIn('registered_offering.id', $registeredOfferings)
            ->where('target.class_id', $offering->class_id)->where('target.subject_id', $offering->subject_id)
            ->exists();
        if ($conflict) {
            throw ValidationException::withMessages(['enrollment' => 'Môn này trùng lịch với môn bạn đã đăng ký trong học kỳ.']);
        }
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
            $this->checkSchedule($class, $subject, $scheduleId);
            $offering = $this->lockOffering($class, $subject);
            if ($status === CourseOffering::CANCELLED) {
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
