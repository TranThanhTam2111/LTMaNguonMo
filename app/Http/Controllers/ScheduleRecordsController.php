<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\GradeWeight;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Models\StudentGrade;
use App\Models\Subject;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScheduleRecordsController extends Controller
{
    public function teacherSchedule(Request $request): View
    {
        $teacher = $request->user()->teacher()->firstOrFail();
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'mode' => ['nullable', 'in:week,day'],
        ]);
        $today = $this->today();
        $reference = isset($filters['date']) ? CarbonImmutable::parse($filters['date'], $today->timezone) : $today;
        $weekStart = $reference->startOfWeek(CarbonInterface::MONDAY);
        $mode = $filters['mode'] ?? 'week';
        $schedules = Schedule::where('teacher_id', $teacher->id)
            ->when($mode === 'day', fn ($query) => $query->where('day_of_week', $reference->dayOfWeekIso + 1))
            ->with(['schoolClass', 'subject'])
            ->orderBy('day_of_week')->orderBy('start_period')->get();
        $offeringStatuses = CourseOffering::whereIn('class_id', $schedules->pluck('class_id'))
            ->whereIn('subject_id', $schedules->pluck('subject_id'))
            ->get()->keyBy(fn (CourseOffering $offering) => $offering->class_id.':'.$offering->subject_id)
            ->map->status;

        return view('teacher.schedules.index', compact('schedules', 'mode', 'reference', 'weekStart', 'today', 'offeringStatuses'));
    }

    public function attendance(Request $request, Schedule $schedule): View
    {
        $this->authorizeSchedule($request, $schedule);
        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? null;
        $date ??= $this->today()->subDays(($this->today()->dayOfWeekIso + 8 - $schedule->day_of_week) % 7)->toDateString();
        $students = $this->roster($schedule);
        $validDate = $this->matchesSchedule($date, $schedule);
        $records = StudentAttendance::whereIn('student_id', $students->modelKeys())
            ->where('subject_id', $schedule->subject_id)
            ->where('start_period', $schedule->start_period)->where('session_date', $date)
            ->get()->keyBy('student_id');

        return view('academic.attendance', compact('schedule', 'students', 'records', 'date', 'validDate'));
    }

    public function saveAttendance(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeSchedule($request, $schedule);
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'records' => ['required', 'array'],
            'records.*' => ['array:status,note'],
            'records.*.status' => ['nullable', Rule::in(array_keys(StudentAttendance::STATUS_LABELS))],
            'records.*.note' => ['nullable', 'string', 'max:255'],
        ]);
        if (! $this->matchesSchedule($data['date'], $schedule)) {
            throw ValidationException::withMessages(['date' => 'Chọn một ngày đã đến và đúng thứ của buổi học.']);
        }

        $this->validateRoster($schedule, $data['records']);
        $rows = [];
        foreach ($data['records'] as $studentId => $record) {
            if (! empty($record['status'])) {
                $rows[] = [
                    'student_id' => $studentId,
                    'subject_id' => $schedule->subject_id,
                    'session_date' => $data['date'],
                    'start_period' => $schedule->start_period,
                    'status' => $record['status'],
                    'note' => $record['note'] ?? null,
                ];
            }
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['records' => 'Chọn trạng thái cho ít nhất một sinh viên.']);
        }

        StudentAttendance::upsert($rows, ['student_id', 'session_date', 'subject_id', 'start_period'], ['status', 'note']);

        return to_route('teacher.attendance.show', ['schedule' => $schedule, 'date' => $data['date']])
            ->with('success', 'Đã lưu điểm danh.');
    }

    public function grades(Request $request, Schedule $schedule): View
    {
        $this->authorizeSchedule($request, $schedule);
        $semester = $request->validate(['semester' => ['nullable', 'string', 'max:50']])['semester'] ?? null;
        $students = $this->roster($schedule);
        $offering = $this->gradeOffering($schedule)->firstOrFail();
        $records = StudentGrade::where('subject_id', $schedule->subject_id)
            ->whereIn('student_id', $students->modelKeys());
        $semesters = (clone $records)->distinct()->pluck('semester')
            ->merge($offering->gradeWeights()->pluck('semester'))->unique()->sort();
        if ($semester === null && $request->routeIs('teacher.*') && $semesters->count() === 1) {
            $semester = $semesters->first();
        }
        $grades = $semester === null ? collect() : $records->where('semester', $semester)->get()->keyBy('student_id');
        $midtermShare = $semester === null ? GradeWeight::DEFAULT_MIDTERM_SHARE : GradeWeight::midtermShare($offering, $semester);
        $routePrefix = $request->routeIs('admin.*') ? 'admin' : 'teacher';

        return view('academic.grades', compact('schedule', 'students', 'grades', 'semester', 'semesters', 'routePrefix', 'midtermShare'));
    }

    public function teacherGradeClasses(Request $request, ?Subject $subject = null): View
    {
        $teacher = $request->user()->teacher()->firstOrFail();
        $schedules = Schedule::opened()->where('teacher_id', $teacher->id)
            ->when($subject, fn (Builder $query) => $query->where('subject_id', $subject->id))
            ->with(['schoolClass', 'subject'])->orderBy('id')->get()
            ->unique(fn (Schedule $schedule) => $schedule->subject_id.':'.$schedule->class_id);

        abort_if($subject !== null && $schedules->isEmpty(), 404);

        $subjects = $schedules->groupBy('subject_id')->sortBy(fn ($classes) => $classes->first()->subject->subject_code);
        $classes = $schedules->sortBy('schoolClass.class_code');

        return view('teacher.grades.index', compact('subject', 'subjects', 'classes'));
    }

    public function saveGrades(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeSchedule($request, $schedule);
        $rules = [
            'semester' => ['required', 'string', 'max:50'],
            'midterm_share' => ['sometimes', 'required', 'integer', 'between:0,100'],
            'records' => ['required', 'array'],
            'records.*' => ['array:'.implode(',', array_keys(StudentGrade::COMPONENTS))],
        ];
        foreach (array_keys(StudentGrade::COMPONENTS) as $field) {
            $rules['records.*.'.$field] = ['nullable', 'numeric', 'between:0,10', 'decimal:0,2'];
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($schedule, $data): void {
            $offering = $this->gradeOffering($schedule)->lockForUpdate()->firstOrFail();
            abort_unless($offering->status === CourseOffering::OPENED, 409, 'Lớp học phần chưa được duyệt mở.');
            $studentIds = $this->roster($schedule)->modelKeys();
            $this->validateRoster($schedule, $data['records'], $studentIds);
            $existing = StudentGrade::where('subject_id', $schedule->subject_id)
                ->where('semester', $data['semester'])->whereIn('student_id', $studentIds)
                ->get()->keyBy('student_id');
            $midtermShare = (int) ($data['midterm_share'] ?? GradeWeight::midtermShare($offering, $data['semester']));
            $offering->gradeWeights()->updateOrCreate(['semester' => $data['semester']], ['midterm_share' => $midtermShare]);

            $rows = [];
            foreach ($existing->keys()->merge(array_keys($data['records']))->unique() as $studentId) {
                $record = ($data['records'][$studentId] ?? []) + ($existing->get($studentId)?->getAttributes() ?? []);
                $scores = array_replace(
                    array_fill_keys(array_keys(StudentGrade::COMPONENTS), null),
                    array_intersect_key($record, StudentGrade::COMPONENTS),
                );
                if (! $existing->has($studentId) && array_filter($scores, fn ($score) => $score !== null) === []) {
                    continue;
                }
                $rows[] = [
                    'student_id' => $studentId,
                    'subject_id' => $schedule->subject_id,
                    'semester' => $data['semester'],
                    ...$scores,
                    'overall_score' => StudentGrade::overall($scores, $midtermShare),
                ];
            }

            StudentGrade::upsert($rows, ['student_id', 'semester', 'subject_id'], array_keys(StudentGrade::SCORE_LABELS));
        });

        $route = $request->routeIs('admin.*') ? 'admin.records.grades' : 'teacher.records.grades';

        return to_route($route, ['schedule' => $schedule, 'semester' => $data['semester']])->with('success', 'Đã lưu điểm.');
    }

    /** @return Collection<int, Student> */
    private function roster(Schedule $schedule): Collection
    {
        return Student::with('user')->where('class_id', $schedule->class_id)
            ->whereHas('user', fn ($query) => $query->whereHas('role', fn ($role) => $role->where('name', 'Student')))
            ->whereHas('enrollments', fn ($query) => $query->forClass($schedule->class_id)
                ->where('subject_id', $schedule->subject_id)->where('status', StudentEnrollment::APPROVED))
            ->orderBy('student_code')->get();
    }

    private function validateRoster(Schedule $schedule, array $records, ?array $studentIds = null): void
    {
        if (array_diff(array_keys($records), $studentIds ?? $this->roster($schedule)->modelKeys()) !== []) {
            throw ValidationException::withMessages(['records' => 'Danh sách lớp đã thay đổi. Vui lòng tải lại trang.']);
        }
    }

    private function gradeOffering(Schedule $schedule): Builder
    {
        return CourseOffering::where('class_id', $schedule->class_id)->where('subject_id', $schedule->subject_id);
    }

    private function authorizeSchedule(Request $request, Schedule $schedule): void
    {
        if ($request->routeIs('teacher.*')) {
            abort_unless($request->user()->teacher?->id === (int) $schedule->teacher_id, 404);
        }
        abort_unless(Schedule::query()->whereKey($schedule->id)->opened()->exists(), 409, 'Lớp học phần chưa được duyệt mở.');
        $schedule->loadMissing(['subject', 'schoolClass']);
    }

    private function matchesSchedule(string $date, Schedule $schedule): bool
    {
        return $date <= $this->today()->toDateString()
            && CarbonImmutable::parse($date)->dayOfWeekIso + 1 === (int) $schedule->day_of_week;
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::today('Asia/Ho_Chi_Minh');
    }
}
