<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolClass extends Model
{
    use SoftDeletes;

    protected $table = 'school_classes';

    protected $fillable = [
        'department_id',
        'major_id',
        'teacher_id',
        'class_code',
        'class_name',
        'school_year',
    ];

    // Lớp thuộc về một khoa
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // Lớp thuộc về một ngành
    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    // Lớp có một giảng viên phụ trách
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    // Lớp có nhiều sinh viên
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'class_id');
    }
}
