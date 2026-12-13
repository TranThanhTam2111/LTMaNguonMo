<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendance extends Model
{
    public const STATUS_LABELS = [
        'present' => 'Có mặt',
        'late' => 'Đi trễ',
        'absent' => 'Vắng',
        'excused' => 'Vắng có phép',
    ];

    protected function casts(): array
    {
        return ['session_date' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
