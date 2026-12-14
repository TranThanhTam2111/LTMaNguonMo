<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Major;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\ForeignKeyConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\CatalogSearch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function classes(Request $request): View
    {
        $keyword = $request->validate(['keyword' => ['nullable', 'string', 'max:150']])['keyword'] ?? '';
        $archived = $request->boolean('archived');
        $classes = SchoolClass::with(['department', 'major', 'teacher.user'])
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->withCount('students')
            ->when($keyword !== '', fn ($query) => CatalogSearch::apply($query, $keyword, ['class_code', 'class_name']))
            ->orderBy('class_code')->paginate(20)->withQueryString();

        return view('admin.catalog.classes', compact('classes', 'keyword', 'archived'));
    }

    public function classForm(?SchoolClass $schoolClass = null): View
    {
        return view('admin.catalog.class-form', [
            'schoolClass' => $schoolClass,
            'departments' => Department::orderBy('department_name')->get(),
            'majors' => Major::with('department')->orderBy('major_name')->get(),
            'teachers' => Teacher::with(['user', 'department'])->orderBy('teacher_code')->get(),
        ]);
    }

    public function saveClass(Request $request, ?SchoolClass $schoolClass = null): RedirectResponse
    {
        $data = $request->validate([
            'class_code' => ['required', 'string', 'max:20', Rule::unique('school_classes')->ignore($schoolClass?->id)],
            'class_name' => ['required', 'string', 'max:100'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'major_id' => ['nullable', 'integer', Rule::exists('majors', 'id')->where('department_id', $request->integer('department_id'))],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->whereNull('deleted_at')->where('department_id', $request->integer('department_id'))],
            'school_year' => ['nullable', 'string', 'max:20'],
        ], [
            'major_id.exists' => 'Ngành phải thuộc khoa đã chọn.',
            'teacher_id.exists' => 'Giảng viên phụ trách phải thuộc khoa đã chọn.',
        ]);

        ($schoolClass ?? new SchoolClass)->fill($data)->save();

        return to_route('admin.classes.index')->with('success', 'Đã lưu lớp học.');
    }

    public function deleteClass(SchoolClass $schoolClass): RedirectResponse
    {
        try {
            $deleted = DB::transaction(function () use ($schoolClass): bool {
                $class = SchoolClass::query()->lockForUpdate()->findOrFail($schoolClass->id);

                if ($class->students()->withTrashed()->exists() || Schedule::where('class_id', $class->id)->exists()) {
                    return false;
                }

                return (bool) $class->delete();
            });
        } catch (ForeignKeyConstraintViolationException) {
            $deleted = false;
        }

        if (! $deleted) {
            return back()->withErrors(['catalog' => 'Lớp đang có sinh viên hoặc thời khóa biểu.']);
        }

        return to_route('admin.classes.index')->with('success', 'Đã chuyển lớp học vào danh sách đã xóa.');
    }

    public function restoreClass(int $schoolClass): RedirectResponse
    {
        SchoolClass::onlyTrashed()->findOrFail($schoolClass)->restore();

        return to_route('admin.classes.index', ['archived' => 1])->with('success', 'Đã khôi phục lớp học.');
    }

    public function subjects(Request $request): View
    {
        $keyword = $request->validate(['keyword' => ['nullable', 'string', 'max:150']])['keyword'] ?? '';
        $archived = $request->boolean('archived');
        $subjects = Subject::with('major')
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->when($keyword !== '', fn ($query) => CatalogSearch::apply($query, $keyword, ['subject_code', 'subject_name']))
            ->orderBy('subject_code')->paginate(20)->withQueryString();

        return view('admin.catalog.subjects', compact('subjects', 'keyword', 'archived'));
    }

    public function subjectForm(?Subject $subject = null): View
    {
        return view('admin.catalog.subject-form', [
            'subject' => $subject,
            'majors' => Major::orderBy('major_name')->get(),
        ]);
    }

    public function saveSubject(Request $request, ?Subject $subject = null): RedirectResponse
    {
        $data = $request->validate([
            'subject_code' => ['required', 'string', 'max:20', Rule::unique('subjects')->ignore($subject?->id)],
            'subject_name' => ['required', 'string', 'max:150'],
            'major_id' => ['required', 'integer', 'exists:majors,id'],
            'credits' => ['required', 'integer', 'between:1,255'],
            'credit_type' => ['sometimes', 'nullable', Rule::in(['theory', 'practice'])],
            'theory_credits' => ['sometimes', 'nullable', 'integer', 'between:0,255'],
            'practice_credits' => ['sometimes', 'nullable', 'integer', 'between:0,255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($data, $subject): void {
            $subject ??= new Subject;
            if ($subject->exists) {
                $subject = Subject::lockForUpdate()->findOrFail($subject->id);
            }
            $subject->fill(\Illuminate\Support\Arr::except($data, ['credit_type']));
            $creditType = $data['credit_type'] ?? null;
            if ($creditType !== null) {
                $subject->theory_credits = $creditType === 'theory' ? $subject->credits : 0;
                $subject->practice_credits = $creditType === 'practice' ? $subject->credits : 0;
            }
            if (($subject->theory_credits !== null || $subject->practice_credits !== null)
                && array_sum($subject->creditComponents()) !== (int) $subject->credits) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'credits' => 'Số tín chỉ cần khớp với phân bổ hiện tại. Chọn một loại môn nếu muốn đổi toàn bộ tín chỉ sang loại đó.',
                ]);
            }
            $subject->save();
        }, 3);

        return to_route('admin.subjects.index')->with('success', 'Đã lưu môn học.');
    }

    public function deleteSubject(Subject $subject): RedirectResponse
    {
        try {
            $deleted = DB::transaction(function () use ($subject): bool {
                $lockedSubject = Subject::query()->lockForUpdate()->findOrFail($subject->id);
                if (StudentEnrollment::where('subject_id', $subject->id)->exists()
                    || Schedule::where('subject_id', $subject->id)->exists()
                    || StudentAttendance::where('subject_id', $subject->id)->exists()
                    || StudentGrade::where('subject_id', $subject->id)->exists()) {
                    return false;
                }

                return (bool) $lockedSubject->delete();
            });
        } catch (ForeignKeyConstraintViolationException) {
            $deleted = false;
        }

        if (! $deleted) {
            return back()->withErrors(['catalog' => 'Môn đang có lịch học, lượt đăng ký, điểm danh hoặc điểm số.']);
        }

        return to_route('admin.subjects.index')->with('success', 'Đã chuyển môn học vào danh sách đã xóa.');
    }

    public function restoreSubject(int $subject): RedirectResponse
    {
        Subject::onlyTrashed()->findOrFail($subject)->restore();

        return to_route('admin.subjects.index', ['archived' => 1])->with('success', 'Đã khôi phục môn học.');
    }
}
