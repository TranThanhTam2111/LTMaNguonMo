<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGrade extends Model
{
    public const ATTENDANCE_WEIGHT = 10;

    public const COMPONENTS = [
        'attendance_score' => 'Chuyên cần',
        'midterm_score' => 'Giữa kỳ',
        'final_score' => 'Cuối kỳ',
    ];

    public const SCORE_LABELS = [
        ...self::COMPONENTS,
        'overall_score' => 'Tổng kết',
    ];

    public static function overall(array $scores, int $midtermShare): ?float
    {
        if (! isset($scores['attendance_score'], $scores['midterm_score'], $scores['final_score'])) {
            return null;
        }

        $attendance = (int) round($scores['attendance_score'] * 100);
        $midterm = (int) round($scores['midterm_score'] * 100);
        $final = (int) round($scores['final_score'] * 100);
        $examWeight = 100 - self::ATTENDANCE_WEIGHT;
        $weighted = $attendance * self::ATTENDANCE_WEIGHT * 100
            + $examWeight * ($midterm * $midtermShare + $final * (100 - $midtermShare));

        return round($weighted / 10000) / 100;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
