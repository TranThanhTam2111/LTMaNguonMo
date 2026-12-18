<?php

use App\Models\User;
use App\Notifications\TeachingScheduleCreated;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $notices = DB::table('notifications')->where('type', TeachingScheduleCreated::class)
            ->where('notifiable_type', User::class)->whereNull('data->schedule_id');

        foreach ($notices->lazyById(100) as $notice) {
            $data = json_decode($notice->data, true, flags: JSON_THROW_ON_ERROR);
            $keys = ['class_code', 'subject', 'semester', 'first_date', 'room', 'start_period', 'end_period'];
            if (array_diff($keys, array_keys($data)) || ! $notice->created_at) {
                continue;
            }

            // A replacement with the same room and time must never inherit an older notice.
            $ids = DB::table('schedules as s')
                ->join('teachers as t', 't.id', '=', 's.teacher_id')
                ->join('school_classes as c', 'c.id', '=', 's.class_id')
                ->join('subjects as m', 'm.id', '=', 's.subject_id')
                ->join('schedule_sessions as b', 'b.schedule_id', '=', 's.id')
                ->where('t.user_id', $notice->notifiable_id)
                ->where('s.created_at', '<=', $notice->created_at)
                ->where(fn ($q) => $q->whereNull('s.cancelled_at')->orWhere('s.cancelled_at', '>=', $notice->created_at))
                ->where('c.class_code', $data['class_code'])->where('m.subject_name', $data['subject'])
                ->where('s.semester', $data['semester'])->where('b.session_date', $data['first_date'])
                ->where('b.room', $data['room'])->where('b.start_period', $data['start_period'])
                ->where('b.end_period', $data['end_period'])
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('schedule_sessions as earlier')
                    ->whereColumn('earlier.schedule_id', 's.id')->whereColumn('earlier.session_date', '<', 'b.session_date'))
                ->limit(2)->pluck('s.id');

            if ($ids->count() === 1) {
                DB::table('notifications')->where('id', $notice->id)->update([
                    'data->schedule_id' => (int) $ids->first(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep the verified IDs, which are also supported by the previous version.
    }
};
