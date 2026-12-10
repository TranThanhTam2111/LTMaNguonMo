<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = Schedule::with(['teacher.user', 'schoolClass', 'subject']);

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('room', 'like', "%{$keyword}%")
                    ->orWhereHas('teacher', function ($teacher) use ($keyword) {
                        $teacher->where('teacher_code', 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('schoolClass', function ($class) use ($keyword) {
                        $class->where('class_code', 'like', "%{$keyword}%")
                            ->orWhere('class_name', 'like', "%{$keyword}%");
                    })
                    ->orWhereHas('subject', function ($subject) use ($keyword) {
                        $subject->where('subject_code', 'like', "%{$keyword}%")
                            ->orWhere('subject_name', 'like', "%{$keyword}%");
                    });
            });
        }

        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', $request->day_of_week);
        }

        $schedules = $query->orderBy('day_of_week')
            ->orderBy('start_period')
            ->paginate(10)
            ->withQueryString();

        $teachers = Teacher::with('user')->get();
        $classes = SchoolClass::all();
        $subjects = Subject::all();

        return view('admin.schedules.index', compact(
            'schedules',
            'teachers',
            'classes',
            'subjects'
        ));
    }

    public function create()
    {
        return redirect()->route('admin.schedules.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'type' => 'nullable|string|max:100',
            'day_of_week' => 'required|integer|between:2,8',
            'start_period' => 'required|integer|min:1|max:20',
            'end_period' => 'required|integer|gte:start_period|max:20',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'required|string|max:100',
        ]);

        $this->checkConflicts($validated);

        Schedule::create($validated);

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Thêm lịch học thành công.');
    }

    public function show(Schedule $schedule)
    {
        return redirect()->route('admin.schedules.index');
    }

    public function edit(Schedule $schedule)
    {
        return redirect()->route('admin.schedules.index');
    }

    public function update(Request $request, Schedule $schedule)
    {
        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'type' => 'nullable|string|max:100',
            'day_of_week' => 'required|integer|between:2,8',
            'start_period' => 'required|integer|min:1|max:20',
            'end_period' => 'required|integer|gte:start_period|max:20',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'required|string|max:100',
        ]);

        $this->checkConflicts($validated, $schedule->id);

        $schedule->update($validated);

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Cập nhật lịch học thành công.');
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Xóa lịch học thành công.');
    }

    private function checkConflicts(array $data, ?int $ignoreId = null): void
    {
        $query = Schedule::where('day_of_week', $data['day_of_week'])
            ->where('start_period', '<=', $data['end_period'])
            ->where('end_period', '>=', $data['start_period']);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $teacherConflict = (clone $query)
            ->where('teacher_id', $data['teacher_id'])
            ->exists();

        $classConflict = (clone $query)
            ->where('class_id', $data['class_id'])
            ->exists();

        $roomConflict = (clone $query)
            ->where('room', $data['room'])
            ->exists();

        if ($teacherConflict || $classConflict || $roomConflict) {
            throw ValidationException::withMessages([
                'start_period' => 'Lịch học bị trùng giảng viên, lớp học hoặc phòng học.',
            ]);
        }
    }
}
