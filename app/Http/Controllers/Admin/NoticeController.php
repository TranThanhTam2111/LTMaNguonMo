<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentNotice;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function index(): View
    {
        $notices = StudentNotice::with(['schoolClass', 'student'])->latest('created_at')->latest('id')->paginate(20);

        return view('admin.notices.index', compact('notices'));
    }

    public function form(?StudentNotice $notice = null): View
    {
        return view('admin.notices.form', [
            'notice' => $notice?->load('student'),
            'classes' => SchoolClass::orderBy('class_code')->get(),
        ]);
    }

    public function save(Request $request, ?StudentNotice $notice = null): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:20000'],
            'audience' => ['required', 'in:all,class,student'],
            'class_id' => ['exclude_unless:audience,class', 'required', 'integer', 'exists:school_classes,id'],
            'student_code' => ['exclude_unless:audience,student', 'required', 'string', 'exists:students,student_code'],
            'published' => ['required', 'boolean'],
        ]);
        $notice ??= new StudentNotice;
        $notice->title = $data['title'];
        $notice->body = $data['body'];
        $notice->class_id = $data['class_id'] ?? null;
        $notice->student_id = isset($data['student_code'])
            ? Student::where('student_code', $data['student_code'])->firstOrFail()->id
            : null;
        $notice->published_at = $request->boolean('published') ? ($notice->published_at ?? now()) : null;
        $notice->save();

        return to_route('admin.notices.index')->with('success', 'Đã lưu thông báo.');
    }

    public function destroy(StudentNotice $notice): RedirectResponse
    {
        $notice->delete();

        return to_route('admin.notices.index')->with('success', 'Đã xóa thông báo.');
    }
}
