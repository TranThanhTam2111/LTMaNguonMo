<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'department_id',
        'teacher_code',
        'phone',
        'gender',
        'date_of_birth',
        'address',
    ];

    // Giảng viên thuộc về một tài khoản
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Giảng viên thuộc về một khoa
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // Một giảng viên có thể phụ trách nhiều lớp
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    // Một giảng viên có thể giảng dạy nhiều môn học
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'teacher_subject')
            ->withTimestamps();
    }
}
