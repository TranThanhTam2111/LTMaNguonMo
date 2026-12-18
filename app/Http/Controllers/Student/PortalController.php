<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePersonalProfileRequest;
use App\Models\CourseOffering;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentNotice;
use App\Services\EnrollmentQueue;
use App\Services\AcademicPolicy;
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

        $week = CarbonImmutable::today('Asia/Ho_Chi_Minh')->startOfWeek(CarbonInterface::MONDAY);

        return view('student.dashboard', [
            'student' => $student->load('schoolClass.major'),
            'enrollmentCount' => $student->enrollments()->active()
                ->whereDoesntHave('courseOffering', fn ($query) => $query->where('status', CourseOffering::CANCELLED))->count(),
            'weeklySessions' => Schedule::calendar($this->personalSchedule($student), $week, $week->addDays(6))->count(),
            'notices' => StudentNotice::visibleTo($student)->latest('published_at')->latest('id')->limit(3)->get(),
        ]);
    }

    public function profile(Request $request): View
    {
        return view('student.profile', [
            'student' => $this->student($request)->load('schoolClass.major'),
        ]);
    }

    public function updateProfile(UpdatePersonalProfileRequest $request): RedirectResponse
    {
        $student = $this->student($request);
        $request->saveProfile($student);

        return to_route('student.profile')->with('status', 'Đã cập nhật thông tin cá nhân.');
    }

    public function courses(Request $request, EnrollmentQueue $queue): View
    {
        $student = $this->student($request);

        $schedules = Schedule::availableTo($student)->with(['subject', 'schoolClass', 'secondSlot'])
            ->orderBy('subject_id')->orderBy('class_id')->get();
        $classes = $schedules->toBase()->groupBy(fn (Schedule $row) => $row->class_id.':'.$row->subject_id);
        $offerings = CourseOffering::current()->whereIn('class_id', $schedules->pluck('class_id')->unique())
            ->withOccupiedCount()->get()->keyBy(fn (CourseOffering $offering) => $offering->class_id.':'.$offering->subject_id);
        $enrolled = $student->enrollments()->active()->with('courseOffering')->get()->keyBy('subject_id');

        $conflicts = $queue->conflicts($student);

        return view('student.courses', compact('classes', 'offerings', 'enrolled', 'conflicts'));
    }

    public function enroll(Request $request, int $subject, EnrollmentQueue $queue): RedirectResponse
    {
        $data = $request->validate(['class_id' => ['nullable', 'integer', 'min:1']]);
        $enrollment = $queue->register($this->student($request), $subject, $data['class_id'] ?? null);
        $message = $enrollment->courseOffering->status === CourseOffering::OPENED
            ? 'Đăng ký thành công.'
            : 'Đã giữ chỗ. Lớp học phần đang chờ xét mở.';

        return to_route('student.enrollments')->with('status', $message);
    }

    public function enrollments(Request $request): View
    {
        $enrollments = $this->student($request)->enrollments()->active()->with(['subject', 'courseOffering.schoolClass'])->latest()->get();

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
            'date' => ['nullable', 'date_format:Y-m-d'],
            'mode' => ['nullable', 'in:week,day'],
        ]);
        $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');
        $reference = isset($filters['date']) ? CarbonImmutable::parse($filters['date'], $today->timezone) : $today;
        $weekStart = $reference->startOfWeek(CarbonInterface::MONDAY);
        $mode = $filters['mode'] ?? (isset($filters['day']) ? 'day' : 'week');

        if (! isset($filters['mode']) && isset($filters['day'])) {
            $reference = $weekStart->addDays($filters['day'] - 2);
        }

        $schedules = Schedule::calendar(
            $this->personalSchedule($student)->with(['subject', 'schoolClass', 'teacher.user']),
            $mode === 'day' ? $reference : $weekStart,
            $mode === 'day' ? $reference : $weekStart->addDays(6),
            showSuspended: true,
        );

        return view('student.timetable', compact('student', 'schedules', 'mode', 'reference', 'weekStart', 'today'));
    }

    public function attendance(Request $request): View
    {
        $attendance = $this->student($request)->attendances();
        $total = (clone $attendance)->count();
        $warnings = AcademicPolicy::absenceWarnings([$this->student($request)->id])->load('subject');
        $exclusions = DB::table('exam_exclusions')->where('student_id', $this->student($request)->id)
            ->join('course_offerings', 'course_offerings.id', '=', 'exam_exclusions.course_offering_id')
            ->join('subjects', 'subjects.id', '=', 'course_offerings.subject_id')
            ->where('course_offerings.status', CourseOffering::OPENED)->pluck('subjects.subject_name');

        return view('student.attendance', [
            'records' => $attendance->with('subject')->latest('session_date')->orderByDesc('start_period')->paginate(20),
            'total' => $total,
            'warnings' => $warnings,
            'exclusions' => $exclusions,
        ]);
    }

    public function grades(Request $request): View
    {
        $grades = $this->student($request)->grades()->with('subject')->latest('created_at')->latest('id')->get();
        $summary = $this->gradeSummary($grades);
        $semesters = $grades->groupBy('semester')->map(fn ($records) => [
            'records' => $records,
            ...$this->gradeSummary($records),
        ]);

        return view('student.grades', compact('summary', 'semesters'));
    }

    private function gradeSummary(\Illuminate\Support\Collection $records): array
    {
        $completed = $records->whereNotNull('overall_score');
        $credits = $completed->sum('subject.credits');

        return [
            'credits' => $credits,
            'average' => $credits ? $completed->sum(fn ($grade) => $grade->overall_score * $grade->subject->credits) / $credits : null,
            'gpa' => $credits ? $completed->sum(fn ($grade) => AcademicPolicy::gradePoint((float) $grade->overall_score) * $grade->subject->credits) / $credits : null,
        ];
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
    private function personalSchedule(Student $student): Builder
    {
        return Schedule::registeredBy($student)->opened();
    }
}
