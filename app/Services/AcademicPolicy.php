<?php

namespace App\Services;

use App\Models\StudentAttendance;
use Illuminate\Support\Collection;

class AcademicPolicy
{
    public static function gradePoint(float $score): float
    {
        $scale = config('academic.gpa_scale');
        krsort($scale, SORT_NUMERIC);
        foreach ($scale as $minimumTenths => $points) {
            if ($score >= $minimumTenths / 10) {
                return (float) $points;
            }
        }

        return 0.0;
    }

    public static function absenceWarnings(array $studentIds, ?int $subjectId = null, ?int $offeringId = null): Collection
    {
        $limit = (int) config('academic.absence_warning_percent');

        return StudentAttendance::query()->whereIn('student_id', $studentIds)
            ->when($subjectId !== null, fn ($query) => $query->where('subject_id', $subjectId))
            ->when($offeringId !== null, fn ($query) => $query->where(fn ($scope) => $scope
                ->where('course_offering_id', $offeringId)->orWhereNull('course_offering_id')))
            ->select('student_id', 'subject_id')
            ->selectRaw('COUNT(*) AS sessions, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS absences', ['absent'])
            ->groupBy('student_id', 'subject_id')->get()
            ->filter(fn ($row) => $row->absences * 100 > $row->sessions * $limit);
    }
}
