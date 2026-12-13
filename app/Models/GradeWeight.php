<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeWeight extends Model
{
    public const DEFAULT_MIDTERM_SHARE = 50;

    public $timestamps = false;

    protected $fillable = ['semester', 'midterm_share'];

    public static function midtermShare(?CourseOffering $offering, string $semester): int
    {
        return (int) ($offering?->gradeWeights()->where('semester', $semester)->value('midterm_share')
            ?? self::DEFAULT_MIDTERM_SHARE);
    }
}
