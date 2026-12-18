<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleWeeklySlot extends Model
{
    protected $primaryKey = 'schedule_id';

    public $incrementing = false;

    public $timestamps = false;
}
