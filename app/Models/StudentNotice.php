<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use Illuminate\Database\Eloquent\SoftDeletes;

class StudentNotice extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id')->withTrashed();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function courseOffering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    #[Scope]
    protected function visibleTo(Builder $query, Student $student): void
    {
        $query->with('courseOffering:id,status')->where('published_at', '<=', now())
            ->where(fn (Builder $audience) => $audience->whereNull('course_offering_id')
                ->orWhere(fn (Builder $private) => $private->where('notice_type', 'enrollment')
                    ->where('student_id', $student->id))
                ->orWhereHas('courseOffering', fn (Builder $offering) => $offering
                    ->where('status', CourseOffering::OPENED)
                    ->where(fn (Builder $recipients) => $recipients
                        ->whereHas('occupied', fn (Builder $enrollment) => $enrollment->where('student_id', $student->id))
                        ->orWhere(fn (Builder $legacy) => $legacy->where('course_offerings.class_id', $student->class_id)
                            ->whereExists($student->enrollments()->getQuery()->active()->selectRaw('1')
                                ->whereNull('course_offering_id')
                                ->whereColumn('student_enrollments.subject_id', 'course_offerings.subject_id'))))))
            ->where(fn (Builder $classes) => $classes->whereNull('class_id')->orWhere('class_id', $student->class_id))
            ->where(fn (Builder $students) => $students->whereNull('student_id')->orWhere('student_id', $student->id));
    }
}
