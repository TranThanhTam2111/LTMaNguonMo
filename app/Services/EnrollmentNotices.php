<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnrollmentNotices
{
    public static function backfill(): void
    {
        $offerings = CourseOffering::with(['subject', 'schoolClass'])->whereHas('occupied');
        foreach ($offerings->lazyById(100) as $offering) {
            self::publish($offering, missingOnly: true);
        }
    }

    public static function publish(CourseOffering $offering, ?int $studentId = null, bool $missingOnly = false): void
    {
        $recipients = $offering->occupied()->when($studentId, fn ($query) => $query->where('student_id', $studentId));
        if ($missingOnly) {
            $recipients->whereNotIn('student_id', DB::table('student_notices')->select('student_id')
                ->where('notice_type', 'enrollment')->whereNotNull('student_id')->where('course_offering_id', $offering->id));
        }
        $subject = $offering->subject?->subject_name ?? 'Môn học #'.$offering->subject_id;
        $class = $offering->schoolClass?->class_code ?? 'Lớp #'.$offering->class_id;
        $body = match ($offering->status) {
            CourseOffering::COLLECTING => 'Bạn đã đăng ký thành công. Lớp đang chờ duyệt mở.',
            CourseOffering::OPENED => 'Lớp học phần đã được duyệt mở. Bạn có thể xem lịch học trong Thời khóa biểu.',
            CourseOffering::CANCELLED => 'Quản trị viên đã hủy lớp học phần này. Vui lòng đăng ký lớp khác nếu có nhu cầu.',
        };
        $now = now();
        $recipients->select('id', 'student_id')->chunkById(250, function ($students) use ($offering, $subject, $class, $body, $now) {
            $rows = $students->map(fn (StudentEnrollment $registration) => [
                'student_id' => $registration->student_id,
                'course_offering_id' => $offering->id,
                'notice_type' => 'enrollment',
                'title' => Str::limit($subject.' · '.$class, 180, ''),
                'body' => $body.($offering->registration_semester ? "\nHọc kỳ: ".$offering->registration_semester : ''),
                'published_at' => $now, 'created_at' => $now, 'updated_at' => $now, 'deleted_at' => null,
            ])->all();
            DB::table('student_notices')->upsert($rows, ['student_id', 'course_offering_id', 'notice_type'],
                ['title', 'body', 'published_at', 'updated_at', 'deleted_at']);
        });
    }
}
