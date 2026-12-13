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
    public function register(Student $student, int $subject): StudentEnrollment
    {
        return DB::transaction(function () use ($student, $subject): StudentEnrollment {
            $student = Student::query()->lockForUpdate()->findOrFail($student->id);
            SchoolClass::query()->lockForUpdate()->findOrFail($student->class_id);
            abort_unless(Schedule::where('class_id', $student->class_id)->where('subject_id', $subject)->exists(), 404);
            $offering = CourseOffering::firstOrCreate(['class_id' => $student->class_id, 'subject_id' => $subject]);
            if ($offering->status === CourseOffering::CANCELLED) {
                throw ValidationException::withMessages(['enrollment' => 'Lớp học phần đã hủy.']);
            }

            $existing = $student->enrollments()->where('subject_id', $subject)->lockForUpdate()->first();

            if ($existing && $existing->course_offering_id === $offering->id && $existing->status !== StudentEnrollment::CANCELLED) {
                return $existing;
            }

            if ($offering->capacity !== null && $offering->occupied()->count() >= $offering->capacity) {
                throw ValidationException::withMessages(['enrollment' => 'Lớp đã đầy. Bạn có thể đăng ký lại khi có chỗ trống.']);
            }

            $offering->increment('last_position');
            $enrollment = $existing ?? $student->enrollments()->make(['subject_id' => $subject]);
            $enrollment->courseOffering()->associate($offering);
            $enrollment->queue_position = $offering->last_position;
            $enrollment->status = StudentEnrollment::APPROVED;
            $enrollment->save();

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

            $current->update(['status' => StudentEnrollment::CANCELLED]);
        }, 3);
    }

    public function configure(int $class, int $subject, int $minimum, ?int $capacity): void
    {
        DB::transaction(function () use ($class, $subject, $minimum, $capacity): void {
            $offering = $this->lockOffering($class, $subject);
            if ($offering->status === CourseOffering::CANCELLED) {
                throw ValidationException::withMessages(['status' => 'Lớp đã hủy.']);
            }
            if ($capacity !== null && $capacity < $minimum) {
                throw ValidationException::withMessages(['capacity' => 'Số chỗ tối đa phải lớn hơn hoặc bằng sĩ số tối thiểu.']);
            }
            if ($capacity !== null && $capacity < $offering->occupied()->count()) {
                throw ValidationException::withMessages(['capacity' => 'Sĩ số tối đa không được thấp hơn số chỗ đang giữ.']);
            }

            if ($offering->status === CourseOffering::OPENED && $minimum !== (int) $offering->minimum_enrollment) {
                throw ValidationException::withMessages(['minimum' => 'Lớp đã được duyệt mở với mức tối thiểu hiện tại.']);
            }

            $offering->update(['minimum_enrollment' => $minimum, 'capacity' => $capacity]);
        }, 3);
    }

    public function decide(int $class, int $subject, string $status): void
    {
        DB::transaction(function () use ($class, $subject, $status): void {
            $offering = $this->lockOffering($class, $subject);
            if ($status === CourseOffering::OPENED) {
                if ($offering->status !== CourseOffering::COLLECTING || ! $this->hasSchedule($class, $subject)) {
                    throw ValidationException::withMessages(['status' => 'Lớp không còn ở trạng thái có thể duyệt mở.']);
                }
                if ($offering->minimum_enrollment === null || $offering->occupied()->count() < $offering->minimum_enrollment) {
                    throw ValidationException::withMessages(['status' => 'Chưa đủ số sinh viên tối thiểu để mở lớp.']);
                }
            }

            $offering->update(['status' => $status]);
        }, 3);
    }

    private function lockOffering(int $class, int $subject): CourseOffering
    {
        SchoolClass::query()->lockForUpdate()->findOrFail($class);
        $offering = CourseOffering::where('class_id', $class)->where('subject_id', $subject)->first();
        if ($offering !== null) {
            return $offering;
        }

        abort_unless($this->hasSchedule($class, $subject), 404);

        return CourseOffering::create(['class_id' => $class, 'subject_id' => $subject]);
    }

    private function hasSchedule(int $class, int $subject): bool
    {
        return Schedule::where('class_id', $class)->where('subject_id', $subject)->exists();
    }
}
