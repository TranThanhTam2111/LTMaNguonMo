<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentNotice;
use App\Models\Subject;
use App\Services\EnrollmentQueue;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $student = $request->user()->student;

        if ($student === null) {
            return view('student.dashboard', ['student' => null]);
        }

        return view('student.dashboard', [
            'student' => $student->load('schoolClass.major'),
            'enrollmentCount' => $student->enrollments()->active()
                ->whereDoesntHave('courseOffering', fn ($query) => $query->where('status', CourseOffering::CANCELLED))->count(),
            'classSessions' => $this->classSchedule($student)->opened()->count(),
            'notices' => StudentNotice::visibleTo($student)->latest('published_at')->latest('id')->limit(3)->get(),
        ]);
    }

    public function profile(Request $request): View
    {
        return view('student.profile', [
            'student' => $this->student($request)->load('schoolClass.major'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $student = $this->student($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['present', 'nullable', 'string', 'max:15'],
            'gender' => ['present', 'nullable', 'in:Nam,Nữ,Khác'],
            'date_of_birth' => ['present', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'address' => ['present', 'nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $student, $data): void {
            $request->user()->update(['name' => $data['name']]);
            $student->update(array_diff_key($data, ['name' => true]));
        });

        return to_route('student.profile')->with('status', 'Đã cập nhật thông tin cá nhân.');
    }

    public function courses(Request $request): View
    {
        $student = $this->student($request);

        return view('student.courses', [
            'subjects' => $this->availableSubjects($student)->orderBy('subject_code')->get(),
            'enrolledStatuses' => $student->enrollments()->active()
                ->forClass($student->class_id)->pluck('status', 'subject_id'),
            'offerings' => CourseOffering::where('class_id', $student->class_id)
                ->withOccupiedCount()->get()->keyBy('subject_id'),
        ]);
    }

    public function enroll(Request $request, int $subject, EnrollmentQueue $queue): RedirectResponse
    {
        $enrollment = $queue->register($this->student($request), $subject);
        $message = $enrollment->courseOffering->status === CourseOffering::OPENED
            ? 'Đăng ký thành công.'
            : 'Đã giữ chỗ. Lớp học phần đang chờ xét mở.';

        return to_route('student.enrollments')->with('status', $message);
    }

    public function enrollments(Request $request): View
    {
        $enrollments = $this->student($request)->enrollments()->active()->with(['subject', 'courseOffering'])->latest()->get();

        return view('student.enrollments', [
            'enrollments' => $enrollments,
            'credits' => $enrollments->where('courseOffering.status', CourseOffering::OPENED)->sum('subject.credits'),
        ]);
    }

    public function cancelEnrollment(Request $request, int $subject, EnrollmentQueue $queue): RedirectResponse
    {
        $enrollment = $this->student($request)->enrollments()->active()->where('subject_id', $subject)->first();
        if ($enrollment !== null) {
            $queue->cancel($enrollment);
        }

        return to_route('student.enrollments')->with('status', 'Đã hủy đăng ký môn học.');
    }

    public function timetable(Request $request): View
    {
        $student = $this->student($request);
        $filters = $request->validate([
            'day' => ['nullable', 'integer', 'between:2,8'],
            'scope' => ['nullable', 'in:class,registered'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'mode' => ['nullable', 'in:week,day'],
        ]);
        $scope = $filters['scope'] ?? 'class';
        $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');
        $reference = isset($filters['date']) ? CarbonImmutable::parse($filters['date'], $today->timezone) : $today;
        $weekStart = $reference->startOfWeek(CarbonInterface::MONDAY);
        $mode = $filters['mode'] ?? (isset($filters['day']) ? 'day' : 'week');

        if (! isset($filters['mode']) && isset($filters['day'])) {
            $reference = $weekStart->addDays($filters['day'] - 2);
        }

        $schedules = $this->classSchedule($student)->opened()
            ->with(['subject', 'teacher.user'])
            ->when($scope === 'registered', fn (Builder $query) => $query->whereIn(
                'subject_id',
                $student->enrollments()->forClass($student->class_id)->where('status', StudentEnrollment::APPROVED)->select('subject_id'),
            ))
            ->when($mode === 'day', fn (Builder $query) => $query->where('day_of_week', $reference->dayOfWeekIso + 1))
            ->orderBy('day_of_week')->orderBy('start_period')->get();

        return view('student.timetable', compact('student', 'schedules', 'scope', 'mode', 'reference', 'weekStart', 'today'));
    }

    public function attendance(Request $request): View
    {
        $attendance = $this->student($request)->attendances();
        $total = (clone $attendance)->count();
        $attended = (clone $attendance)->whereIn('status', ['present', 'late'])->count();

        return view('student.attendance', [
            'records' => $attendance->with('subject')->latest('session_date')->orderByDesc('start_period')->paginate(20),
            'total' => $total,
            'attended' => $attended,
        ]);
    }

    public function grades(Request $request): View
    {
        $allGrades = $this->student($request)->grades()->with('subject')->latest('created_at')->latest('id')->get();
        $filters = $request->validate(['semester' => ['nullable', 'string', 'max:50']]);
        $semester = $filters['semester'] ?? null;
        $semesters = $allGrades->pluck('semester')->unique()->values();
        $grades = $semester === null ? $allGrades : $allGrades->where('semester', $semester);
        $completed = $allGrades->whereNotNull('overall_score');
        $credits = $completed->sum('subject.credits');
        $average = $credits > 0
            ? $completed->sum(fn ($grade) => $grade->overall_score * $grade->subject->credits) / $credits
            : null;

        return view('student.grades', compact('grades', 'semester', 'semesters', 'credits', 'average'));
    }

    public function notices(Request $request): View
    {
        $notices = StudentNotice::visibleTo($this->student($request))
            ->latest('published_at')->latest('id')->paginate(15);

        return view('student.notices', compact('notices'));
    }

    public function showNotice(Request $request, int $notice): View
    {
        $notice = StudentNotice::visibleTo($this->student($request))->findOrFail($notice);

        return view('student.notice', compact('notice'));
    }

    public function password(): View
    {
        return view('student.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('Mật khẩu mới không được dài quá 72 byte.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'current_password.current_password' => 'Mật khẩu hiện tại không đúng.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'password.max' => 'Mật khẩu mới không được dài quá 72 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
            'password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ]);

        $user = $request->user();
        $user->password = $data['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();
        $request->session()->regenerate(true);

        return to_route('student.password')->with('status', 'Đã đổi mật khẩu.');
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(404, 'Tài khoản chưa được liên kết hồ sơ sinh viên.');
    }

    /** @return Builder<Schedule> */
    private function classSchedule(Student $student): Builder
    {
        return Schedule::query()->where('class_id', $student->class_id);
    }

    /** @return Builder<Subject> */
    private function availableSubjects(Student $student): Builder
    {
        return Subject::query()->whereIn('id', $this->classSchedule($student)->select('subject_id'));
    }
}
