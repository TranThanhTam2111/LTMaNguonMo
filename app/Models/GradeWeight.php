<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeWeight extends Model
{
    public const DEFAULT_MIDTERM_SHARE = 50;

    public const MIDTERM_PRESETS = [50, 40];

    public $timestamps = false;

    protected $fillable = ['semester', 'midterm_share', 'entry_deadline'];

    public static function entryDeadline(?CourseOffering $offering, string $semester): ?string
    {
        return $offering?->gradeWeights()->where('semester', $semester)->value('entry_deadline');
    }

    public static function isLocked(?string $deadline): bool
    {
        return $deadline !== null && now('Asia/Ho_Chi_Minh')->gte(\Carbon\CarbonImmutable::parse($deadline, 'Asia/Ho_Chi_Minh'));
    }

    public static function midtermShare(?CourseOffering $offering, string $semester): int
    {
        return (int) ($offering?->gradeWeights()->where('semester', $semester)->value('midterm_share')
            ?? self::DEFAULT_MIDTERM_SHARE);
    }
}
