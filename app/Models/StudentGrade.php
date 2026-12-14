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

    protected function casts(): array
    {
        return array_fill_keys(array_keys(self::SCORE_LABELS), 'decimal:2');
    }

    public function saveWithHistory(array $values, User $actor): void
    {
        $before = $this->exists ? $this->only(array_keys(self::SCORE_LABELS)) : null;
        $this->forceFill($values);
        if ($this->exists && ! $this->isDirty(array_keys(self::SCORE_LABELS))) {
            return;
        }

        $this->save();
        \Illuminate\Support\Facades\DB::table('grade_changes')->insert([
            'student_grade_id' => $this->id,
            'user_id' => $actor->id,
            'actor_name' => $actor->name,
            'before' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after' => json_encode($this->only(array_keys(self::SCORE_LABELS)), JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    public static function weightBasisPoints(int $preset): array
    {
        $attendance = self::ATTENDANCE_WEIGHT * 100;
        $remaining = 10000 - $attendance;
        $final = in_array($preset, GradeWeight::MIDTERM_PRESETS, true)
            ? (100 - $preset) * 100
            : intdiv($remaining * (100 - $preset), 100);

        return [$attendance, $remaining - $final, $final];
    }

    public static function overall(array $scores, int $midtermShare): ?float
    {
        if (isset($scores['attendance_score']) && (float) $scores['attendance_score'] < 8) {
            return 0.0;
        }

        if (! isset($scores['attendance_score'], $scores['midterm_score'], $scores['final_score'])) {
            return null;
        }

        $attendance = (int) round($scores['attendance_score'] * 100);
        $midterm = (int) round($scores['midterm_score'] * 100);
        $final = (int) round($scores['final_score'] * 100);
        [$attendanceWeight, $midtermWeight, $finalWeight] = self::weightBasisPoints($midtermShare);
        $weighted = $attendance * $attendanceWeight + $midterm * $midtermWeight + $final * $finalWeight;

        return round($weighted / 100000) / 10;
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
