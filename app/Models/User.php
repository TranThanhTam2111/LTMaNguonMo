<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $attributes = ['is_active' => true];

    protected $fillable = [
        'name',
        'email',
        'username',
        'is_active',
        'password',
        'role_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    // Tài khoản thuộc về một vai trò
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // Tài khoản có thông tin giảng viên
    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    // Tài khoản có thông tin sinh viên
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function archivedTeacher(): HasOne
    {
        return $this->hasOne(Teacher::class)->onlyTrashed();
    }

    public function hasArchivedProfile(): bool
    {
        return $this->archivedStudent()->exists() || $this->archivedTeacher()->exists();
    }

    public function archivedStudent(): HasOne
    {
        return $this->hasOne(Student::class)->onlyTrashed();
    }
}
