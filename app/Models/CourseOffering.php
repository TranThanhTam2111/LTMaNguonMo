<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseOffering extends Model
{
    public const MINIMUM_ENROLLMENT = 1;

    public const COLLECTING = 'collecting';

    public const OPENED = 'opened';

    public const CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::COLLECTING => 'Đang nhận đăng ký',
        self::OPENED => 'Đã duyệt mở',
        self::CANCELLED => 'Đã hủy lớp',
    ];

    public $timestamps = false;

    protected $attributes = ['status' => self::COLLECTING, 'minimum_enrollment' => self::MINIMUM_ENROLLMENT];

    protected $fillable = ['class_id', 'subject_id', 'capacity', 'minimum_enrollment', 'status'];

    #[Scope]
    protected function current(Builder $query): void
    {
        $query->where('course_offerings.is_current', true);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function occupied(): HasMany
    {
        return $this->enrollments()->active();
    }

    public function gradeWeights(): HasMany
    {
        return $this->hasMany(GradeWeight::class);
    }

    #[Scope]
    protected function withOccupiedCount(Builder $query): void
    {
        $query->withCount('occupied');
    }
}
