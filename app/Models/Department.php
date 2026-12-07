<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = [
        'department_code',
        'department_name',
        'description',
    ];

    // Một khoa có nhiều giảng viên
    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    // Một khoa có nhiều lớp học
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    // Một khoa có nhiều ngành học
    public function majors(): HasMany
    {
        return $this->hasMany(Major::class);
    }
}
