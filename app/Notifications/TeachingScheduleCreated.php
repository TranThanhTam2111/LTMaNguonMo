<?php

namespace App\Notifications;

use App\Models\Schedule;
use Illuminate\Notifications\Notification;

class TeachingScheduleCreated extends Notification
{
    public function __construct(private Schedule $schedule, private array $firstSession) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'schedule_id' => $this->schedule->id,
            'subject' => $this->schedule->subject->subject_name,
            'class_code' => $this->schedule->schoolClass->class_code,
            'semester' => $this->schedule->semester,
            'first_date' => $this->firstSession['session_date'],
            'start_period' => $this->firstSession['start_period'],
            'end_period' => $this->firstSession['end_period'],
            'room' => $this->firstSession['room'],
        ];
    }
}
