<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Major extends Model
{
    protected $fillable = [
        'department_id',
        'major_code',
        'major_name',
        'description',
    ];

    // Một ngành thuộc một khoa
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    // Một ngành có nhiều môn học
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    // Một ngành có nhiều lớp
    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }
}
