<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'class_id',
        'student_code',
        'phone',
        'gender',
        'date_of_birth',
        'address',
    ];

    // Sinh viên thuộc về một tài khoản
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Sinh viên thuộc về một lớp
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    // Sinh viên có nhiều bản ghi điểm
    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
