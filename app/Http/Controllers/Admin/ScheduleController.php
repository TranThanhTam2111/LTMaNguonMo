<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Schedule;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\SchedulePlan;
use App\Services\TeachingPeriods;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Services\CatalogSearch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    private const ROOM_PREFIXES = ['A1', 'B1', 'A2', 'B2'];

    public function index(Request $request)
    {
        $query = Schedule::with(['teacher.user', 'schoolClass', 'subject.major.department', 'secondSlot'])->withCount('sessions');

        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:active,cancelled'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);
        if (($filters['status'] ?? 'active') === 'cancelled') {
            $query->cancelled();
        }
        $keyword = $filters['keyword'] ?? '';
        $departmentId = $filters['department_id'] ?? null;
        $departments = Department::orderBy('department_name')->get(['id', 'department_name']);
        if ($departmentId !== null) {
            $query->whereHas('subject.major', fn ($major) => $major->where('department_id', $departmentId));
        }
        if ($keyword !== '') {
            $query->join('teachers', 'teachers.id', '=', 'schedules.teacher_id')
                ->join('users', 'users.id', '=', 'teachers.user_id')
                ->join('school_classes', 'school_classes.id', '=', 'schedules.class_id')
                ->join('subjects', 'subjects.id', '=', 'schedules.subject_id')
                ->addSelect('schedules.*');
            CatalogSearch::apply($query, $keyword, [
                'schedules.room', 'teachers.teacher_code', 'users.name', 'school_classes.class_code',
                'school_classes.class_name', 'subjects.subject_code', 'subjects.subject_name',
            ]);
        }

        if ($request->filled('day_of_week')) {
            $query->where(fn ($days) => $days->where('day_of_week', $request->day_of_week)
                ->orWhereHas('secondSlot', fn ($slot) => $slot->where('day_of_week', $request->day_of_week)));
        }

        $schedules = $query->orderBy('day_of_week')
            ->orderBy('start_period')
            ->paginate(10)
            ->withQueryString();

        return view('admin.schedules.index', compact('schedules', 'departments', 'departmentId'));
    }

    public function create()
    {
        return $this->form();
    }

    private function form(?Schedule $schedule = null)
    {
        $teachers = Teacher::with('user')->get();
        $classes = SchoolClass::all();
        $subjects = Subject::with('major')->get();
        $roomGroups = $this->roomGroups();
        $periods = TeachingPeriods::TIMES;
        $offeringSemesters = CourseOffering::current()->where('status', '!=', CourseOffering::CANCELLED)
            ->whereNotNull('registration_semester')
            ->get(['class_id', 'subject_id', 'registration_semester'])
            ->mapWithKeys(fn (CourseOffering $offering) => [
                $offering->class_id.':'.$offering->subject_id => $offering->registration_semester,
            ]);

        $canSetDeadline = $schedule !== null && Schedule::whereKey($schedule->id)->opened()->exists();
        $others = Schedule::query()->when($schedule, fn ($query) => $query->whereKeyNot($schedule->id));
        $components = (clone $others)->whereNotNull('semester')
            ->get(['class_id', 'subject_id', 'semester', 'type', 'component_credits']);
        $bookings = $others->reservingResources()
            ->with('sessions:id,schedule_id,session_date,start_period,end_period,start_time,end_time,room')
            ->get(['id', 'class_id', 'teacher_id', 'day_of_week', 'start_period', 'end_period', 'start_time', 'end_time', 'room', 'starts_on'])
            ->load('secondSlot')->toBase()->flatMap->weeklyLessons()->values();
        $makeups = $schedule?->sessions()->whereHas('approvedMakeup')->with('approvedMakeup')->get()
            ->keyBy('approvedMakeup.original_date')->map->only(['session_date', 'start_period', 'end_period', 'room']) ?? [];

        return view('admin.schedules.form', compact(
            'components', 'bookings', 'makeups',
            'schedule', 'canSetDeadline', 'teachers', 'classes', 'subjects', 'roomGroups', 'periods', 'offeringSemesters',
        ));
    }

    public function store(Request $request)
    {
        $this->persist($request);

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Thêm lịch học thành công. Đã gửi thông báo cho giảng viên.');
    }

    public function show(Schedule $schedule)
    {
        return redirect()->route('admin.schedules.index');
    }

    public function edit(Schedule $schedule)
    {
        return $this->form($schedule);
    }

    public function update(Request $request, Schedule $schedule)
    {
        $this->persist($request, $schedule);

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Cập nhật lịch học thành công.');
    }

    public function destroy(Schedule $schedule)
    {
        try {
            DB::transaction(function () use ($schedule): void {
                DB::table('schedule_days')->orderBy('day_of_week')->lockForUpdate()->get();
                $schedule = Schedule::lockForUpdate()->findOrFail($schedule->id);
                $pair = $schedule->only(['class_id', 'subject_id']);
                if (! Schedule::where($pair)->whereKeyNot($schedule->id)->exists()
                    && CourseOffering::current()->where($pair)->exists()) {
                    throw ValidationException::withMessages([
                        'schedule' => 'Đây là lịch cuối của lớp học phần. Hãy chọn Hủy lớp trong Xét mở lớp học phần để hủy cả lịch và lớp.',
                    ]);
                }
                if ($schedule->sessions()->whereHas('approvedMakeup')->exists()) {
                    throw ValidationException::withMessages(['schedule' => 'Không thể xóa lịch có buổi dạy bù đã duyệt.']);
                }

                if (StudentAttendance::query()
                    ->whereIn('schedule_session_id', $schedule->sessions()->select('id'))
                    ->exists()) {
                    throw ValidationException::withMessages(['schedule' => 'Không thể xóa lịch có buổi đã điểm danh.']);
                }

                $schedule->delete();
            }, 3);
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
                throw $exception;
            }

            return back()->withErrors(['schedule' => 'Không thể xóa lịch vì còn dữ liệu liên quan.']);
        }

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Xóa lịch học thành công.');
    }

    private function persist(Request $request, ?Schedule $schedule = null): void
    {
        $planned = $schedule === null || $schedule->starts_on !== null || $request->filled('starts_on');
        $metadata = $planned ? 'required' : 'nullable';
        $data = $request->validate([
            'teacher_id' => ['required', \Illuminate\Validation\Rule::exists('teachers', 'id')->whereNull('deleted_at')],
            'class_id' => ['required', \Illuminate\Validation\Rule::exists('school_classes', 'id')->whereNull('deleted_at')],
            'subject_id' => ['required', \Illuminate\Validation\Rule::exists('subjects', 'id')->whereNull('deleted_at')],
            'type' => $planned ? 'required|in:theory,practice' : 'nullable|string|max:100',
            'day_of_week' => 'required|integer|between:2,8',
            'start_period' => 'required|integer|min:1|max:20',
            'end_period' => 'required|integer|gte:start_period|max:20',
            'start_time' => $planned ? 'nullable|date_format:H:i' : 'required|date_format:H:i',
            'end_time' => $planned ? 'nullable|date_format:H:i' : 'required|date_format:H:i|after:start_time',
            'room' => 'required|string|max:100',
            'semester' => $metadata.'|string|max:50',
            'starts_on' => $metadata.'|date_format:Y-m-d',
            'component_credits' => 'nullable|integer|min:1|max:255',
            'excluded_dates' => 'nullable|string|max:1500',
            'second' => ['prohibited'],
        ]);
        $sameAssignment = $schedule !== null
            && (int) $schedule->teacher_id === (int) $data['teacher_id']
            && (int) $schedule->subject_id === (int) $data['subject_id']
            && (int) $schedule->class_id === (int) $data['class_id'];
        $subject = Subject::with('major')->findOrFail($data['subject_id']);
        $teacherDepartment = Teacher::findOrFail($data['teacher_id'])->department_id;
        if (! $sameAssignment && (int) $subject->major?->department_id !== (int) $teacherDepartment) {
            throw ValidationException::withMessages(['subject_id' => 'Giảng viên phải thuộc khoa quản lý ngành của môn học.']);
        }

        $data['room'] = Str::upper(trim($data['room']));
        if (! $planned) {
            $this->saveSchedule(Arr::except($data, ['semester', 'starts_on', 'component_credits', 'excluded_dates', 'second']), $schedule);
            return;
        }

        $class = SchoolClass::findOrFail($data['class_id']);
        $existingPair = $schedule !== null && (int) $schedule->subject_id === (int) $subject->id
            && (int) $schedule->class_id === (int) $class->id;
        if (! $existingPair && ($class->major_id === null || (int) $class->major_id !== (int) $subject->major_id)) {
            throw ValidationException::withMessages(['class_id' => 'Lớp phải thuộc cùng ngành với môn học.']);
        }
        $subjectCredits = (int) $subject->credits;
        $components = $subject->creditComponents();
        $existingComponent = $schedule !== null && (int) $schedule->subject_id === $subject->id
            && ($schedule->type ?: 'theory') === $data['type'];
        if ($components !== [] && ! isset($components[$data['type']])) {
            throw ValidationException::withMessages(['type' => 'Môn này chưa được cấu hình cho loại lớp đã chọn.']);
        }
        if ($request->boolean('auto_component') && $components === [] && ! $existingComponent) {
            throw ValidationException::withMessages(['subject_id' => 'Hãy cấu hình tín chỉ lý thuyết và thực hành trong danh mục môn trước khi xếp lớp.']);
        }
        $credits = (int) ($components[$data['type']] ?? $data['component_credits'] ?? $subjectCredits);
        if ($credits > $subjectCredits) {
            throw ValidationException::withMessages(['component_credits' => 'Tín chỉ của phần học không được lớn hơn tổng tín chỉ của môn.']);
        }
        $excluded = preg_split('/[\s,]+/', $data['excluded_dates'] ?? '', -1, PREG_SPLIT_NO_EMPTY);
        validator(['excluded_dates' => $excluded], ['excluded_dates.*' => 'date_format:Y-m-d'])->validate();

        $first = $this->validateSlot(Arr::only($data, SchedulePlan::SLOT_FIELDS), $data['type']);
        $values = array_replace(Arr::except($data, ['second']), $first, [
            'component_credits' => $credits,
            'total_periods' => $credits * ($data['type'] === 'practice' ? 30 : 15),
            'excluded_dates' => array_values(array_unique($excluded)),
        ]);
        app(SchedulePlan::class)->save($schedule, $values);
    }

    private function validateSlot(array $slot, string $type): array
    {
        $periods = TeachingPeriods::TIMES[$type];
        $start = $periods[$slot['start_period']] ?? null;
        $end = $periods[$slot['end_period']] ?? null;
        if (! $start || ! $end || $start['session'] !== $end['session']) {
            throw ValidationException::withMessages(['start_period' => 'Tiết bắt đầu và kết thúc phải cùng một ca.']);
        }

        $slot['room'] = Str::upper(trim($slot['room']));
        $rooms = array_values($this->roomGroups());
        $allowed = $type === 'practice' ? $rooms[0] : array_merge(...$rooms);
        if (! in_array($slot['room'], $allowed, true)) {
            throw ValidationException::withMessages(['room' => $type === 'practice'
                ? 'Thực hành phải chọn phòng máy A101–A110.'
                : 'Vui lòng chọn phòng trong danh sách.']);
        }

        return array_replace($slot, ['start_time' => $start['start'], 'end_time' => $end['end']]);
    }

    private function saveSchedule(array $data, ?Schedule $schedule = null): void
    {
        if (! in_array($data['room'], array_merge(...array_values($this->roomGroups())), true)
            && ($schedule === null || $data['room'] !== Str::upper(trim($schedule->room)))) {
            throw ValidationException::withMessages(['room' => 'Vui lòng chọn phòng trong danh sách.']);
        }

        DB::transaction(function () use ($data, $schedule): void {
            DB::table('schedule_days')->where('day_of_week', $data['day_of_week'])->lockForUpdate()->first();
            if ($schedule) {
                $schedule = Schedule::lockForUpdate()->findOrFail($schedule->id);
                SchedulePlan::checkAssignment($schedule, $data);
            }
            $this->checkConflicts($data, $schedule?->id);
            ($schedule ?? new Schedule)->fill($data)->save();
        }, 3);
    }

    private function roomGroups(): array
    {
        $groups = [];
        foreach (self::ROOM_PREFIXES as $prefix) {
            $groups["{$prefix}01 – {$prefix}10"] = array_map(
                fn ($number) => sprintf('%s%02d', $prefix, $number),
                range(1, 10),
            );
        }

        return $groups;
    }

    private function checkConflicts(array $data, ?int $ignoreId = null): void
    {
        $booked = Schedule::reservingResources()
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->with(['secondSlot', 'sessions' => fn ($sessions) => $sessions->where('day_of_week', $data['day_of_week'])])
            ->get()->toBase()->flatMap(fn (Schedule $row) => $row->starts_on === null
                ? $row->weeklyLessons()
                : $row->sessions->map(fn ($session) => (clone $row)->forceFill($session->only(SchedulePlan::SLOT_FIELDS))))
            ->filter(fn (Schedule $slot) => $slot->day_of_week == $data['day_of_week']
                && (($slot->start_period <= $data['end_period'] && $slot->end_period >= $data['start_period'])
                    || (substr($slot->start_time, 0, 5) < $data['end_time'] && substr($slot->end_time, 0, 5) > $data['start_time'])));

        $teacherConflict = $booked->contains('teacher_id', $data['teacher_id']);
        $classConflict = $booked->contains('class_id', $data['class_id']);
        $roomConflict = $booked->contains(fn (Schedule $slot) => strtoupper(trim($slot->room)) === $data['room']);

        if ($roomConflict) {
            throw ValidationException::withMessages([
                'room' => "Phòng {$data['room']} đã được sử dụng trong khung giờ này.",
            ]);
        }

        if ($teacherConflict || $classConflict) {
            throw ValidationException::withMessages([
                'start_period' => 'Lịch học bị trùng giảng viên hoặc lớp học.',
            ]);
        }
    }
}
