<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEnrollment extends Model
{
    public const APPROVED = 'approved';

    public const CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::APPROVED => 'Đã đăng ký',
        self::CANCELLED => 'Đã hủy',
    ];

    protected $attributes = ['status' => self::APPROVED];

    protected $fillable = ['student_id', 'subject_id', 'status'];

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', self::APPROVED);
    }

    #[Scope]
    protected function forClass(Builder $query, int $class): void
    {
        $query->where(fn (Builder $options) => $options->whereNull('course_offering_id')
            ->orWhereHas('courseOffering', fn (Builder $offering) => $offering->where('class_id', $class)));
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function courseOffering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
