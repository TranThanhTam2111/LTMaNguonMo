<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentNotice extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    #[Scope]
    protected function visibleTo(Builder $query, Student $student): void
    {
        $query->where('published_at', '<=', now())
            ->where(fn (Builder $classes) => $classes->whereNull('class_id')->orWhere('class_id', $student->class_id))
            ->where(fn (Builder $students) => $students->whereNull('student_id')->orWhere('student_id', $student->id));
    }
}
