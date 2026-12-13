<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\GradeWeight;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicReportController extends Controller
{
    public function attendance(Request $request): View
    {
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:150'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $query = $this->filterStudent(StudentAttendance::query(), $filters);
        if (isset($filters['date'])) {
            $query->where('session_date', $filters['date']);
        }
        $summary = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $records = $query->with(['student.user', 'student.schoolClass', 'subject'])
            ->latest('session_date')->latest('id')->paginate(25)->withQueryString();
        $classes = SchoolClass::orderBy('class_code')->get();

        return view('admin.records.attendance', compact('records', 'summary', 'classes', 'filters'));
    }

    public function grades(Request $request): View
    {
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:150'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'semester' => ['nullable', 'string', 'max:50'],
        ]);
        $query = $this->filterStudent(StudentGrade::query(), $filters);
        if (isset($filters['semester'])) {
            $query->where('semester', $filters['semester']);
        }
        $average = (clone $query)->avg('overall_score');
        $records = $query->with(['student.user', 'student.schoolClass', 'subject'])
            ->latest('updated_at')->latest('id')->paginate(25)->withQueryString();
        $classes = SchoolClass::orderBy('class_code')->get();
        $semesters = StudentGrade::distinct()->orderBy('semester')->pluck('semester');
        $schedules = Schedule::opened()->with(['schoolClass', 'subject'])->orderBy('id')->get()->unique(fn (Schedule $schedule) => $schedule->class_id.':'.$schedule->subject_id);

        return view('admin.records.grades', compact('records', 'average', 'classes', 'filters', 'semesters', 'schedules'));
    }

    public function openSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate(['schedule_id' => ['required', 'integer', 'exists:schedules,id']]);

        return to_route('admin.records.grades', $data['schedule_id']);
    }

    public function editGrade(StudentGrade $grade): View
    {
        $grade->load(['student.user', 'subject']);
        $midtermShare = GradeWeight::midtermShare($this->gradeOffering($grade)->first(), $grade->semester);

        return view('admin.records.edit-grade', compact('grade', 'midtermShare'));
    }

    public function updateGrade(Request $request, StudentGrade $grade): RedirectResponse
    {
        $scores = $request->validate(array_fill_keys(
            array_keys(StudentGrade::COMPONENTS),
            ['present', 'nullable', 'numeric', 'between:0,10', 'decimal:0,2'],
        ) + ['overall_score' => ['prohibited']]);
        DB::transaction(function () use ($grade, $scores): void {
            $offering = $this->gradeOffering($grade)->lockForUpdate()->first();
            $midtermShare = GradeWeight::midtermShare($offering, $grade->semester);
            $grade->refresh()->forceFill(array_intersect_key($scores, StudentGrade::COMPONENTS) + [
                'overall_score' => StudentGrade::overall($scores, $midtermShare),
            ])->save();
        });

        return to_route('admin.grades.index', ['semester' => $grade->semester])->with('success', 'Đã cập nhật điểm.');
    }

    private function gradeOffering(StudentGrade $grade): Builder
    {
        return CourseOffering::where('class_id', $grade->student->class_id)->where('subject_id', $grade->subject_id);
    }

    private function filterStudent(Builder $query, array $filters): Builder
    {
        return $query->whereHas('student', function (Builder $student) use ($filters): void {
            if (isset($filters['class_id'])) {
                $student->where('class_id', $filters['class_id']);
            }
            if (isset($filters['keyword'])) {
                $keyword = '%'.$filters['keyword'].'%';
                $student->where(function (Builder $student) use ($keyword): void {
                    $student->where('student_code', 'like', $keyword)
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $keyword));
                });
            }
        });
    }
}
