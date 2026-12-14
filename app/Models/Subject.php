<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

use Illuminate\Database\Eloquent\SoftDeletes;

class Subject extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'major_id',
        'subject_code',
        'subject_name',
        'credits',
        'theory_credits',
        'practice_credits',
        'description',
    ];

    public function creditComponents(): array
    {
        return array_filter([
            'theory' => (int) $this->theory_credits,
            'practice' => (int) $this->practice_credits,
        ]);
    }

    // Một môn học thuộc một ngành
    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    // Một môn học có thể do nhiều giảng viên phụ trách
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'teacher_subject')
            ->withTimestamps();
    }
}
