<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\GradeWeight;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Services\AcademicPolicy;
use App\Services\GradeSpreadsheet;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
        $schedules = Schedule::calendar(
            Schedule::where('teacher_id', $teacher->id)->with(['schoolClass', 'subject']),
            $mode === 'day' ? $reference : $weekStart,
            $mode === 'day' ? $reference : $weekStart->addDays(6),
        );
        $offeringStatuses = CourseOffering::current()->whereIn('class_id', $schedules->pluck('class_id'))
            ->whereIn('subject_id', $schedules->pluck('subject_id'))
            ->get()->keyBy(fn (CourseOffering $offering) => $offering->class_id.':'.$offering->subject_id)
            ->map->status;

        return view('teacher.schedules.index', compact('schedules', 'mode', 'reference', 'weekStart', 'today', 'offeringStatuses'));
    }

    public function attendance(Request $request, Schedule $schedule): View
    {
        $this->authorizeSchedule($request, $schedule);
        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? null;
        $sessions = $schedule->sessions()->orderBy('session_date')->get()->keyBy('session_date');
        if ($schedule->starts_on !== null && $date === null) {
            $date = ($sessions->keys()->filter(fn ($day) => $day <= $this->today()->toDateString())->last()
                ?? $sessions->keys()->first());
        }
        $date ??= $this->today()->subDays(($this->today()->dayOfWeekIso + 8 - $schedule->day_of_week) % 7)->toDateString();
        $students = $this->roster($schedule);
        $session = $sessions->get($date);
        $validDate = $this->matchesSchedule($date, $schedule, $session);
        $offering = $this->gradeOffering($schedule)->firstOrFail();
        $records = StudentAttendance::whereIn('student_id', $students->modelKeys())
            ->where(fn ($query) => $query->where('course_offering_id', $offering->id)->orWhereNull('course_offering_id'))
            ->where('subject_id', $schedule->subject_id)
            ->where('start_period', $session?->start_period ?? $schedule->start_period)->where('session_date', $date)
            ->get()->keyBy('student_id');

        $warnings = AcademicPolicy::absenceWarnings($students->modelKeys(), $schedule->subject_id, $offering->id)->keyBy('student_id');
        $exclusions = DB::table('exam_exclusions')->where('course_offering_id', $offering->id)->pluck('student_id')->flip();

        return view('academic.attendance', compact('schedule', 'students', 'records', 'date', 'validDate', 'warnings', 'exclusions', 'sessions', 'session'));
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
        DB::transaction(function () use ($schedule, $request, $data): void {
            $schedule = Schedule::lockForUpdate()->findOrFail($schedule->id);
            $this->authorizeSchedule($request, $schedule);
            $session = $schedule->sessions()->where('session_date', $data['date'])->first();
            if (! $this->matchesSchedule($data['date'], $schedule, $session)) {
                throw ValidationException::withMessages(['date' => 'Chọn một buổi có trong lịch và đã đến ngày học.']);
            }

            $this->validateRoster($schedule, $data['records']);
            $offering = $this->gradeOffering($schedule)->firstOrFail();
            $rows = [];
            foreach ($data['records'] as $studentId => $record) {
                if (! empty($record['status'])) {
                    $rows[] = [
                        'student_id' => $studentId,
                        'subject_id' => $schedule->subject_id,
                        'course_offering_id' => $offering->id,
                        'session_date' => $data['date'],
                        'start_period' => $session?->start_period ?? $schedule->start_period,
                        'schedule_session_id' => $session?->id,
                        'status' => $record['status'],
                        'note' => $record['note'] ?? null,
                    ];
                }
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['records' => 'Chọn trạng thái cho ít nhất một sinh viên.']);
            }

            StudentAttendance::upsert($rows, ['student_id', 'session_date', 'subject_id', 'start_period'], ['status', 'note', 'course_offering_id', 'schedule_session_id']);
        }, 3);

        return to_route('teacher.attendance.show', ['schedule' => $schedule, 'date' => $data['date']])
            ->with('success', 'Đã lưu điểm danh.');
    }

    public function setExamExclusion(Request $request, Schedule $schedule, Student $student): RedirectResponse
    {
        $this->authorizeSchedule($request, $schedule);
        $this->validateRoster($schedule, [$student->id => []]);
        $excluded = (bool) $request->validate(['excluded' => ['required', 'boolean']])['excluded'];
        $offering = $this->gradeOffering($schedule)->firstOrFail();
        $key = ['course_offering_id' => $offering->id, 'student_id' => $student->id];
        if ($excluded) {
            if (AcademicPolicy::absenceWarnings([$student->id], $schedule->subject_id, $offering->id)->isEmpty()) {
                throw ValidationException::withMessages(['excluded' => 'Sinh viên chưa vượt ngưỡng vắng không phép.']);
            }
            DB::table('exam_exclusions')->upsert([$key + [
                'confirmed_by' => $request->user()->id, 'confirmed_at' => now(),
            ]], ['course_offering_id', 'student_id'], ['confirmed_by', 'confirmed_at']);
        } else {
            DB::table('exam_exclusions')->where($key)->delete();
        }

        return back()->with('success', $excluded ? 'Đã xác nhận cấm thi.' : 'Đã gỡ cấm thi.');
    }

    public function grades(Request $request, Schedule $schedule): View
    {
        $this->authorizeSchedule($request, $schedule);
        $students = $this->roster($schedule);
        $offering = $this->gradeOffering($schedule)->firstOrFail();
        $records = StudentGrade::where('subject_id', $schedule->subject_id)
            ->whereIn('student_id', $students->modelKeys());
        $semester = $this->gradeSemester($schedule, $offering, $records);
        $grades = $semester === null ? collect() : $records->where('semester', $semester)->get()->keyBy('student_id');
        $midtermShare = $semester === null ? GradeWeight::DEFAULT_MIDTERM_SHARE : GradeWeight::midtermShare($offering, $semester);
        $deadline = $semester === null ? null : GradeWeight::entryDeadline($offering, $semester);
        $locked = GradeWeight::isLocked($deadline);

        $preview = $this->gradeImportPreview($request, $schedule);
        $midtermShare = $preview['midterm_share'] ?? $midtermShare;

        return view('academic.grades', compact('schedule', 'students', 'grades', 'semester', 'midtermShare', 'deadline', 'locked', 'preview'));
    }

    private function gradeSemester(Schedule $schedule, CourseOffering $offering, Builder $records): ?string
    {
        if ($schedule->semester) {
            return $schedule->semester;
        }

        if ($offering->registration_semester && $offering->registration_semester !== 'Học kỳ hiện tại') {
            return $offering->registration_semester;
        }

        $semesters = (clone $records)->distinct()->pluck('semester')
            ->merge($offering->gradeWeights()->pluck('semester'))->unique();

        return $semesters->count() === 1 ? $semesters->first() : null;
    }

    public function gradeDeadline(Request $request, Schedule $schedule): View
    {
        $this->authorizeSchedule($request, $schedule);
        $offering = $this->gradeOffering($schedule)->firstOrFail();
        $semester = $request->validate(['semester' => ['nullable', 'string', 'max:50']])['semester']
            ?? $schedule->semester ?? $offering->registration_semester;
        $deadlines = $offering->gradeWeights()->whereNotNull('entry_deadline')->orderBy('semester')->get();
        $deadline = $semester === null ? null : GradeWeight::entryDeadline($offering, $semester);

        return view('admin.schedules.grade-deadline', compact('schedule', 'semester', 'deadline', 'deadlines'));
    }

    public function setGradeDeadline(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeSchedule($request, $schedule);
        $data = $request->validate([
            'semester' => ['required', 'string', 'max:50'],
            'entry_deadline' => ['present', 'nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        DB::transaction(function () use ($schedule, $data): void {
            $offering = $this->gradeOffering($schedule)->lockForUpdate()->firstOrFail();
            $offering->gradeWeights()->updateOrCreate(['semester' => $data['semester']], [
                'midterm_share' => GradeWeight::midtermShare($offering, $data['semester']),
                'entry_deadline' => $data['entry_deadline'] === null ? null : str_replace('T', ' ', $data['entry_deadline']).':00',
            ]);
        });

        return to_route('admin.records.grades.deadline.show', ['schedule' => $schedule, 'semester' => $data['semester']])
            ->with('success', 'Đã cập nhật hạn nhập điểm.');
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

    public function gradeTemplate(Request $request, Schedule $schedule, GradeSpreadsheet $spreadsheet): StreamedResponse
    {
        [$students, $semester] = $this->gradeImportContext($request, $schedule);


        return $spreadsheet->template($schedule, $semester, $students);
    }

    public function previewGradeImport(Request $request, Schedule $schedule, GradeSpreadsheet $spreadsheet): RedirectResponse
    {
        [$students, $semester, $grades] = $this->gradeImportContext($request, $schedule);
        $request->session()->forget('grade_import');
        $request->validate(['workbook' => ['required', 'file', 'extensions:xlsx', 'max:5120']], [
            'workbook.required' => 'Hãy chọn một file bảng điểm Excel.',
            'workbook.extensions' => 'Hãy chọn file Excel .xlsx theo mẫu.',
            'workbook.max' => 'File Excel không được vượt quá 5 MB.',
        ]);
        $import = $spreadsheet->read($request->file('workbook')->getRealPath(), $schedule, $semester, $students);
        $records = $import['records'];
        $baseline = [];
        foreach ($records as $studentId => $scores) {
            foreach (array_keys(StudentGrade::COMPONENTS) as $field) {
                $baseline[$studentId][$field] = $grades->get($studentId)?->{$field};
            }
        }
        $request->session()->put('grade_import', [
            'schedule_id' => $schedule->id,
            'user_id' => $request->user()->id,
            'token' => Str::random(32),
            'semester' => $semester,
            'records' => $records,
            'midterm_share' => $import['midterm_share'],
            'baseline' => $baseline,
        ]);

        return to_route('teacher.records.grades', $schedule);
    }

    public function confirmGradeImport(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorizeSchedule($request, $schedule);
        $data = $request->validate(['token' => ['required', 'string', 'size:32']]);
        $preview = $this->gradeImportPreview($request, $schedule);
        if ($preview === null || ! hash_equals($preview['token'], $data['token'])) {
            throw ValidationException::withMessages(['workbook' => 'Bản xem trước đã thay đổi. Hãy tải lại file Excel.']);
        }

        $this->persistGrades($request, $schedule, $preview, $preview['baseline']);
        $request->session()->forget('grade_import');

        return to_route('teacher.records.grades', $schedule)
            ->with('success', 'Đã lưu điểm từ Excel cho '.count($preview['records']).' sinh viên.');
    }

    private function gradeImportContext(Request $request, Schedule $schedule): array
    {
        $this->authorizeSchedule($request, $schedule);
        $students = $this->roster($schedule);
        $offering = $this->gradeOffering($schedule)->firstOrFail();
        $records = StudentGrade::where('subject_id', $schedule->subject_id)->whereIn('student_id', $students->modelKeys());
        $semester = $this->gradeSemester($schedule, $offering, $records);
        if ($semester === null || GradeWeight::isLocked(GradeWeight::entryDeadline($offering, $semester))) {
            throw ValidationException::withMessages(['workbook' => 'Bảng điểm chưa có học kỳ hoặc đã hết hạn nhập.']);
        }

        return [$students, $semester, $records->where('semester', $semester)->get()->keyBy('student_id')];
    }

    private function gradeImportPreview(Request $request, Schedule $schedule): ?array
    {
        $preview = $request->session()->get('grade_import');
        if (($preview['schedule_id'] ?? null) !== $schedule->id || ($preview['user_id'] ?? null) !== $request->user()->id) {
            return null;
        }

        return $preview;
    }

    private function persistGrades(Request $request, Schedule $schedule, array $data, array $baseline): void
    {
        DB::transaction(function () use ($schedule, $data, $request, $baseline): void {
            $schedule = Schedule::lockForUpdate()->findOrFail($schedule->id);
            $offering = $this->gradeOffering($schedule)->lockForUpdate()->firstOrFail();
            abort_unless($offering->status === CourseOffering::OPENED, 409, 'Lớp học phần chưa được duyệt mở.');
            $studentIds = $this->roster($schedule)->modelKeys();
            $records = StudentGrade::where('subject_id', $schedule->subject_id)->whereIn('student_id', $studentIds);
            $semester = $this->gradeSemester($schedule, $offering, $records);
            if ($semester === null || (isset($data['semester']) && $data['semester'] !== $semester)) {
                throw ValidationException::withMessages(['semester' => 'Chỉ được nhập điểm cho học kỳ của lớp học phần.']);
            }
            if (GradeWeight::isLocked(GradeWeight::entryDeadline($offering, $semester))) {
                throw ValidationException::withMessages(['semester' => 'Bảng điểm đã khóa vì hết hạn nhập.']);
            }
            $this->validateRoster($schedule, $data['records'], $studentIds);
            $existing = $records->where('semester', $semester)->get()->keyBy('student_id');
            foreach ($baseline as $studentId => $scores) {
                foreach ($scores as $field => $previous) {
                    if ($existing->get($studentId)?->{$field} !== $previous) {
                        throw ValidationException::withMessages(['workbook' => 'Điểm trong bảng đã thay đổi sau khi xem trước. Hãy tải lại file để kiểm tra.']);
                    }
                }
            }

            $midtermShare = $data['midterm_share'];
            $offering->gradeWeights()->updateOrCreate(['semester' => $semester], ['midterm_share' => $midtermShare]);

            foreach ($existing->keys()->merge(array_keys($data['records']))->unique() as $studentId) {
                $record = ($data['records'][$studentId] ?? []) + ($existing->get($studentId)?->getAttributes() ?? []);
                $scores = array_replace(
                    array_fill_keys(array_keys(StudentGrade::COMPONENTS), null),
                    array_intersect_key($record, StudentGrade::COMPONENTS),
                );
                if (! $existing->has($studentId) && array_filter($scores, fn ($score) => $score !== null) === []) {
                    continue;
                }
                ($existing->get($studentId) ?? new StudentGrade)->saveWithHistory([
                    'student_id' => $studentId,
                    'subject_id' => $schedule->subject_id,
                    'semester' => $semester,
                    ...$scores,
                    'overall_score' => StudentGrade::overall($scores, $midtermShare),
                ], $request->user());
            }
        }, 3);
    }

    /** @return Collection<int, Student> */
    private function roster(Schedule $schedule): Collection
    {
        return Student::with('user')
            ->whereHas('user', fn ($query) => $query->whereHas('role', fn ($role) => $role->where('name', 'Student')))
            ->whereHas('enrollments', fn ($query) => $query->active()->where('subject_id', $schedule->subject_id)
                ->where(fn ($enrollment) => $enrollment
                    ->whereHas('courseOffering', fn ($offering) => $offering->current()
                        ->where('status', CourseOffering::OPENED)->where('class_id', $schedule->class_id))
                    ->orWhere(fn ($legacy) => $legacy->whereNull('course_offering_id')
                        ->where('students.class_id', $schedule->class_id))))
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
        return CourseOffering::current()->where('class_id', $schedule->class_id)->where('subject_id', $schedule->subject_id);
    }

    private function authorizeSchedule(Request $request, Schedule $schedule): void
    {
        if ($request->routeIs('teacher.*')) {
            abort_unless($request->user()->teacher?->id === (int) $schedule->teacher_id, 404);
        }
        abort_unless(Schedule::query()->whereKey($schedule->id)->opened()->exists(), 409, 'Lớp học phần chưa được duyệt mở.');
        $schedule->loadMissing(['subject', 'schoolClass']);
    }

    private function matchesSchedule(string $date, Schedule $schedule, ?\App\Models\ScheduleSession $session): bool
    {
        return $date <= $this->today()->toDateString()
            && ($schedule->starts_on !== null
                ? $session !== null
                : CarbonImmutable::parse($date)->dayOfWeekIso + 1 === (int) $schedule->day_of_week);
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::today('Asia/Ho_Chi_Minh');
    }
}
