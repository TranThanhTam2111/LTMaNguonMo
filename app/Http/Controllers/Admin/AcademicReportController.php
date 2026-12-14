<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use App\Services\CatalogSearch;

class AcademicReportController extends Controller
{
    public function attendance(Request $request): View
    {
        $filters = $request->validate([
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $classes = SchoolClass::orderBy('class_code')->get();
        $selectedClass = $classes->firstWhere('id', $filters['class_id'] ?? null);
        $records = null;
        if ($selectedClass !== null) {
            $records = $this->filterStudent(StudentAttendance::query(), $filters)
                ->whereIn('status', ['absent', 'excused'])
                ->when(isset($filters['date']), fn ($query) => $query->where('session_date', $filters['date']))
                ->with(['student.user', 'subject'])
                ->latest('session_date')->latest('id')->paginate(25)->withQueryString();
        }

        return view('admin.records.attendance', compact('records', 'classes', 'selectedClass', 'filters'));
    }

    public function grades(Request $request): View
    {
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:150'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'semester' => ['nullable', 'string', 'max:50'],
        ]);
        $classes = SchoolClass::orderBy('class_code')->get();
        $allClasses = $request->boolean('all_classes');
        if ($allClasses) {
            abort_if(isset($filters['student_id']), 404);
            $roster = Student::query()->join('users', 'users.id', '=', 'students.user_id')
                ->select('students.*')->with(['user', 'schoolClass']);
            CatalogSearch::apply($roster, $filters['keyword'] ?? '', ['students.student_code', 'users.name']);
            $students = $roster->orderBy('users.name')->orderBy('students.id')->paginate(25)->withQueryString();

            return view('admin.records.grades', [
                'selectedClass' => null, ...compact('classes', 'allClasses', 'students', 'filters'),
            ]);
        }

        abort_if(isset($filters['student_id']) && ! isset($filters['class_id']), 404);
        if (! isset($filters['class_id'])) {

            return view('admin.records.grades', ['classes' => $classes, 'selectedClass' => null]);
        }

        $selectedClass = SchoolClass::findOrFail($filters['class_id']);
        $roster = Student::where('students.class_id', $selectedClass->id);
        $selectedStudent = isset($filters['student_id'])
            ? (clone $roster)->with('user')->findOrFail($filters['student_id'])
            : null;

        if ($selectedStudent === null) {
            $roster->join('users', 'users.id', '=', 'students.user_id')->select('students.*')->with('user');
            CatalogSearch::apply($roster, $filters['keyword'] ?? '', ['students.student_code', 'users.name']);
            $students = $roster->orderBy('students.student_code')->paginate(25)->withQueryString();

            return view('admin.records.grades', compact('classes', 'selectedClass', 'selectedStudent', 'students', 'filters'));
        }

        $query = $selectedStudent->grades();
        $semesters = (clone $query)->distinct()->orderBy('semester')->pluck('semester');
        $query->when(isset($filters['semester']), fn ($query) => $query->where('semester', $filters['semester']));
        $records = $query->with('subject')->orderBy('semester')->orderBy('subject_id')->get();
        $graded = $records->whereNotNull('overall_score');
        $credits = $graded->sum('subject.credits');
        $average = $credits ? $graded->sum(fn ($grade) => $grade->overall_score * $grade->subject->credits) / $credits : null;
        $pendingSubjects = $selectedStudent->enrollments()->active()->with(['subject', 'courseOffering'])
            ->whereHas('courseOffering', fn ($offering) => $offering->where('status', 'opened')
                ->when(isset($filters['semester']), fn ($offering) => $offering->where('registration_semester', $filters['semester'])))
            ->whereNotIn('subject_id', $records->pluck('subject_id'))->get();

        return view('admin.records.grades', compact('classes', 'selectedClass', 'selectedStudent', 'records', 'average', 'credits', 'filters', 'semesters', 'pendingSubjects'));
    }

    private function filterStudent(Builder $query, array $filters): Builder
    {
        return $query->whereHas('student', function (Builder $student) use ($filters): void {
            if (isset($filters['class_id'])) {
                $student->where('class_id', $filters['class_id']);
            }
        });
    }
}
