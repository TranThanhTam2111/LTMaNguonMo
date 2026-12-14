<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Services\EnrollmentQueue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\CatalogSearch;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(CourseOffering::STATUS_LABELS))],
            'keyword' => ['nullable', 'string', 'max:150'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);
        $status = $filters['status'] ?? null;
        $keyword = $filters['keyword'] ?? '';
        $departmentId = $filters['department_id'] ?? null;
        $departments = Department::orderBy('department_name')->get();
        $pairs = DB::table('schedules')->select('class_id', 'subject_id')
            ->union(DB::table('course_offerings')->select('class_id', 'subject_id'));
        $counts = StudentEnrollment::query()->active()->selectRaw('course_offering_id, COUNT(*) AS registered')
            ->whereNotNull('course_offering_id')->groupBy('course_offering_id');
        $classes = DB::query()->fromSub($pairs, 'pairs')
            ->join('school_classes as classes', 'classes.id', '=', 'pairs.class_id')
            ->join('departments', 'departments.id', '=', 'classes.department_id')
            ->join('subjects', 'subjects.id', '=', 'pairs.subject_id')
            ->leftJoin('course_offerings as offerings', function ($join): void {
                $join->on('offerings.class_id', '=', 'pairs.class_id')->on('offerings.subject_id', '=', 'pairs.subject_id');
            })
            ->leftJoinSub($counts, 'counts', 'counts.course_offering_id', '=', 'offerings.id')
            ->select('pairs.*', 'classes.class_code', 'classes.class_name', 'subjects.subject_code', 'subjects.subject_name',
                'classes.department_id', 'departments.department_name', 'offerings.minimum_enrollment', 'offerings.capacity',
                'offerings.registration_semester')
            ->selectRaw('COALESCE(offerings.status, ?) AS status, COALESCE(counts.registered, 0) AS registered', [CourseOffering::COLLECTING])
            ->selectRaw('EXISTS (SELECT 1 FROM schedules WHERE schedules.class_id = pairs.class_id AND schedules.subject_id = pairs.subject_id) AS has_schedule')
            ->when($departmentId !== null, fn ($query) => $query->where('classes.department_id', $departmentId))
            ->when(
                $status !== null,
                fn ($query) => $query->whereRaw('COALESCE(offerings.status, ?) = ?', [CourseOffering::COLLECTING, $status]),
                fn ($query) => $query->whereRaw('COALESCE(offerings.status, ?) != ?', [CourseOffering::COLLECTING, CourseOffering::CANCELLED]),
            )
            ->when($keyword !== '', fn ($query) => CatalogSearch::apply($query, $keyword,
                ['classes.class_code', 'classes.class_name', 'subjects.subject_code', 'subjects.subject_name']))
            ->orderBy('departments.department_name')->orderBy('classes.department_id')
            ->orderBy('classes.class_code')->orderBy('subjects.subject_code')->paginate(20)->withQueryString();

        return view('admin.enrollments.index', compact('classes', 'status', 'keyword', 'departments', 'departmentId'));
    }

    public function settings(Request $request, SchoolClass $schoolClass, Subject $subject, EnrollmentQueue $queue): RedirectResponse
    {
        $data = $request->validate([
            'minimum' => ['required', 'integer', 'between:1,10000'],
            'capacity' => ['present', 'nullable', 'integer', 'between:1,10000', 'gte:minimum'],
            'registration_semester' => ['sometimes', 'required', 'string', 'max:50'],
        ], ['capacity.gte' => 'Số chỗ tối đa phải lớn hơn hoặc bằng sĩ số tối thiểu.']);
        $queue->configure($schoolClass->id, $subject->id, (int) $data['minimum'], isset($data['capacity']) ? (int) $data['capacity'] : null, $data['registration_semester'] ?? null);

        return back()->with('success', 'Đã lưu sĩ số lớp học phần.');
    }

    public function decision(Request $request, SchoolClass $schoolClass, Subject $subject, EnrollmentQueue $queue): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in([CourseOffering::OPENED, CourseOffering::CANCELLED])]]);
        $queue->decide($schoolClass->id, $subject->id, $data['status']);

        return back()->with('success', $data['status'] === CourseOffering::OPENED ? 'Đã duyệt mở lớp học phần.' : 'Đã hủy lớp học phần.');
    }
}
