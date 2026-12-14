<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Schedule;
use App\Models\StudentNotice;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function create(Request $request): View
    {
        $offerings = $this->assignedOfferings($request)->with(['subject', 'schoolClass'])
            ->orderBy('class_id')->orderBy('subject_id')->get();

        return view('teacher.notices.create', compact('offerings'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_offering_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:20000'],
        ]);

        $offering = $this->assignedOfferings($request)->findOrFail($data['course_offering_id']);
        $notice = new StudentNotice;
        $notice->courseOffering()->associate($offering);
        $notice->title = $data['title'];
        $notice->body = $data['body'];
        $notice->published_at = now();
        $notice->save();

        return to_route('teacher.notices.create')->with('success', 'Đã gửi thông báo cho lớp học phần.');
    }

    private function assignedOfferings(Request $request): Builder
    {
        $teacher = $request->user()->teacher()->firstOrFail();

        return CourseOffering::where('status', CourseOffering::OPENED)
            ->whereExists(Schedule::query()->selectRaw('1')
                ->where('teacher_id', $teacher->id)
                ->whereColumn('schedules.class_id', 'course_offerings.class_id')
                ->whereColumn('schedules.subject_id', 'course_offerings.subject_id'));
    }
}
