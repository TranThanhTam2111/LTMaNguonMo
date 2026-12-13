<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    #[Scope]
    protected function opened(Builder $query): void
    {
        $query->whereExists(CourseOffering::query()->selectRaw('1')
            ->whereColumn('course_offerings.class_id', 'schedules.class_id')
            ->whereColumn('course_offerings.subject_id', 'schedules.subject_id')
            ->where('course_offerings.status', CourseOffering::OPENED));
    }

    protected $fillable = [
        'teacher_id',
        'class_id',
        'subject_id',
        'type',
        'day_of_week',
        'start_period',
        'end_period',
        'start_time',
        'end_time',
        'room',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
