<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\MakeupRequest;
use App\Models\Schedule;
use App\Models\ScheduleSession;
use App\Models\Subject;
use App\Services\MakeupScheduling;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MakeupController extends Controller
{
    public function index(Request $request, MakeupScheduling $makeup): View
    {
        $teacher = $request->user()->teacher()->firstOrFail();
        $filters = $request->validate([
            'subject_id' => ['nullable', 'integer'],
            'session_id' => ['nullable', 'integer'],
        ]);
        $now = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $requests = MakeupRequest::where('teacher_id', $teacher->id)
            ->whereHas('session.schedule')
            ->with('session.schedule.subject')->latest('id')->paginate(10)->withQueryString();
        $upcoming = ScheduleSession::whereHas('schedule', fn ($schedule) => $schedule->opened()->where('teacher_id', $teacher->id))
            ->whereNotIn('id', MakeupRequest::whereIn('status', ['pending', 'approved'])->select('schedule_session_id'))
            ->where(fn ($time) => $time->where('session_date', '>', $now->toDateString())
                ->orWhere(fn ($sameDay) => $sameDay->where('session_date', $now->toDateString())
                    ->where('start_time', '>', $now->format('H:i:s'))));
        $subjects = Subject::whereIn('id', Schedule::whereIn('id', (clone $upcoming)->select('schedule_id'))
            ->select('subject_id'))->orderBy('subject_name')->get();

        $subjectId = $filters['subject_id'] ?? null;
        if ($subjectId === null && isset($filters['session_id'])) {
            $subjectId = (clone $upcoming)->with('schedule')->find($filters['session_id'])?->schedule->subject_id;
        }

        $subject = $subjects->find($subjectId);
        $sessions = $subject ? $upcoming->whereHas('schedule', fn ($schedule) => $schedule->where('subject_id', $subject->id))
            ->with('schedule.schoolClass')->orderBy('session_date')->orderBy('start_period')->get() : collect();
        $selected = isset($filters['session_id']) ? $sessions->firstWhere('id', $filters['session_id']) : null;
        $slots = $selected ? $makeup->suggestions($selected) : [];

        return view('teacher.makeup.index', compact('subjects', 'subject', 'sessions', 'selected', 'slots', 'requests'));
    }

    public function store(Request $request, MakeupScheduling $makeup): RedirectResponse
    {
        $teacher = $request->user()->teacher()->firstOrFail();
        $data = $request->validate([
            'session_id' => ['required', 'integer'],
            'slot' => ['required', 'string', 'max:24'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $session = ScheduleSession::whereHas('schedule', fn ($schedule) => $schedule->where('teacher_id', $teacher->id))
            ->findOrFail($data['session_id']);
        $makeup->submit($session, $teacher->id, $data);

        return to_route('teacher.makeup.index')->with('success', 'Đã gửi yêu cầu xin nghỉ và dạy bù cho admin.');
    }
}
