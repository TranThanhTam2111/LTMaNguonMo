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
    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');
        $notices = StudentNotice::with(['schoolClass', 'student', 'courseOffering.schoolClass', 'courseOffering.subject'])
            ->where(fn ($query) => $query->whereNull('notice_type')->orWhere('notice_type', '!=', 'enrollment'))
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->latest('created_at')->latest('id')->paginate(20)->withQueryString();

        return view('admin.notices.index', compact('notices', 'archived'));
    }

    public function form(?StudentNotice $notice = null): View
    {
        abort_if($notice?->notice_type === 'enrollment', 404);
        return view('admin.notices.form', [
            'notice' => $notice?->load(['student', 'courseOffering.schoolClass', 'courseOffering.subject']),
            'classes' => SchoolClass::orderBy('class_code')->get(),
        ]);
    }

    public function save(Request $request, ?StudentNotice $notice = null): RedirectResponse
    {
        abort_if($notice?->notice_type === 'enrollment', 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:20000'],
            'audience' => ['required', 'in:all,class,student'],
            'class_id' => ['exclude_unless:audience,class', 'required', 'integer', \Illuminate\Validation\Rule::exists('school_classes', 'id')->whereNull('deleted_at')],
            'student_code' => ['exclude_unless:audience,student', 'required', 'string', 'exists:students,student_code'],
            'published' => ['required', 'boolean'],
        ]);
        $notice ??= new StudentNotice;
        $notice->title = $data['title'];
        $notice->body = $data['body'];
        if ($notice->course_offering_id === null) {
            $notice->class_id = $data['class_id'] ?? null;
            $notice->student_id = isset($data['student_code'])
                ? Student::where('student_code', $data['student_code'])->firstOrFail()->id
                : null;
        }
        $notice->published_at = $request->boolean('published') ? ($notice->published_at ?? now()) : null;
        $notice->save();

        return to_route('admin.notices.index')->with('success', 'Đã lưu thông báo.');
    }

    public function destroy(StudentNotice $notice): RedirectResponse
    {
        abort_if($notice->notice_type === 'enrollment', 404);
        $notice->delete();

        return to_route('admin.notices.index')->with('success', 'Đã chuyển thông báo vào danh sách đã xóa.');
    }

    public function restore(int $notice): RedirectResponse
    {
        $archived = StudentNotice::onlyTrashed()->findOrFail($notice);
        abort_if($archived->notice_type === 'enrollment', 404);
        $archived->restore();

        return to_route('admin.notices.index', ['archived' => 1])->with('success', 'Đã khôi phục thông báo.');
    }
}
