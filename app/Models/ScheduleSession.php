<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScheduleSession extends Model
{
    public $timestamps = false;

    public function approvedMakeup(): HasOne
    {
        return $this->hasOne(MakeupRequest::class)->where('status', 'approved');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }
}
