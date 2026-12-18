<?php

namespace App\Services;

use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;

class OfferingCancellation
{
    /** @return array<int, string> Reasons keyed by offering ID. */
    public static function reasons(array $ids): array
    {
        if (! $ids) {
            return [];
        }

        $schedules = DB::table('schedules as s')->whereNull('s.cancelled_at')
            ->whereColumn('s.class_id', 'o.class_id')->whereColumn('s.subject_id', 'o.subject_id');
        $members = DB::table('student_enrollments as e')
            ->join('students as st', 'st.id', '=', 'e.student_id')
            ->where('e.status', StudentEnrollment::APPROVED)
            ->whereColumn('e.subject_id', 'o.subject_id')
            ->where(fn ($q) => $q->whereColumn('e.course_offering_id', 'o.id')
                ->orWhere(fn ($legacy) => $legacy->whereNull('e.course_offering_id')->whereColumn('st.class_id', 'o.class_id')))
            ->select('e.student_id');
        $weekday = DB::getDriverName() === 'sqlite'
            ? "(CAST(strftime('%w', a.session_date) AS INTEGER) + 6) % 7 + 2"
            : 'WEEKDAY(a.session_date) + 2';
        $attendance = DB::table('student_attendances as a')->select('a.id')
            ->whereColumn('a.course_offering_id', 'o.id')
            ->orWhere(fn ($q) => $q->whereNull('a.course_offering_id')
                ->whereIn('a.schedule_session_id', (clone $schedules)
                    ->join('schedule_sessions as b', 'b.schedule_id', '=', 's.id')->select('b.id')))
            ->orWhere(fn ($legacy) => $legacy->whereNull('a.course_offering_id')->whereNull('a.schedule_session_id')
                ->whereColumn('a.subject_id', 'o.subject_id')->whereIn('a.student_id', clone $members)
                ->whereExists((clone $schedules)->selectRaw('1')
                    ->leftJoin('schedule_sessions as b', 'b.schedule_id', '=', 's.id')
                    ->leftJoin('schedule_weekly_slots as w', 'w.schedule_id', '=', 's.id')
                    ->where(fn ($slot) => $slot
                        ->where(fn ($dated) => $dated->whereColumn('b.session_date', 'a.session_date')
                            ->whereColumn('b.start_period', 'a.start_period'))
                        ->orWhere(fn ($weekly) => $weekly->whereNull('s.starts_on')
                            ->where(fn ($slots) => $slots
                                ->where(fn ($first) => $first->whereColumn('s.start_period', 'a.start_period')
                                    ->whereRaw("s.day_of_week = $weekday"))
                                ->orWhere(fn ($second) => $second->whereColumn('w.start_period', 'a.start_period')
                                    ->whereRaw("w.day_of_week = $weekday")))))));

        // Grades are keyed by student, subject and semester, not by offering.
        $grades = DB::table('student_grades as g')->select('g.id')
            ->whereIn('g.student_id', $members)
            ->whereColumn('g.subject_id', 'o.subject_id')
            ->whereRaw('COALESCE(g.attendance_score, g.midterm_score, g.final_score, g.overall_score) IS NOT NULL')
            ->whereRaw("g.semester = COALESCE((".$schedules->selectRaw('MAX(s.semester)')->toSql()."),
                NULLIF(o.registration_semester, 'Học kỳ hiện tại'), g.semester)");

        $records = DB::table('course_offerings as o')->whereIn('o.id', $ids)->select('o.id')
            ->selectSub($attendance->limit(1), 'attendance_id')
            ->selectSub($grades->limit(1), 'grade_id')->get();
        $reasons = [];
        foreach ($records as $record) {
            $data = array_filter([
                $record->attendance_id ? 'điểm danh' : null,
                $record->grade_id ? 'điểm số' : null,
            ]);
            if ($data) {
                $reasons[$record->id] = 'Không thể hủy lớp vì đã có dữ liệu '.implode(' và ', $data).'.';
            }
        }

        return $reasons;
    }
}
