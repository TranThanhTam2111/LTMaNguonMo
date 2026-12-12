<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    // Hiển thị lớp và môn học được phân công
    public function index()
    {
        $teacher = Teacher::where('user_id', auth()->id())
            ->firstOrFail();

        $schedules = Schedule::with(['schoolClass', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->orderBy('day_of_week')
            ->get();

        return view('teacher.grades.index', compact('schedules'));
    }

    // Xem danh sách sinh viên và điểm
    public function show($classId, $subjectId)
    {
        $teacher = Teacher::where('user_id', auth()->id())
            ->firstOrFail();

        $schedule = Schedule::with(['schoolClass', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->firstOrFail();

        $students = Student::with([
            'user',
            'grades' => function ($query) use ($subjectId, $teacher) {
                $query->where('subject_id', $subjectId)
                    ->where('teacher_id', $teacher->id);
            }
        ])
            ->where('class_id', $classId)
            ->orderBy('student_code')
            ->get();

        return view('teacher.grades.show', compact(
            'schedule',
            'students'
        ));
    }

    // Nhập điểm hoặc cập nhật điểm
    public function save(Request $request, $classId, $subjectId, $studentId)
    {
        $teacher = Teacher::where('user_id', auth()->id())
            ->firstOrFail();

        // Kiểm tra giảng viên có được phân công lớp và môn này không
        Schedule::where('teacher_id', $teacher->id)
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->firstOrFail();

        // Kiểm tra sinh viên thuộc lớp
        Student::where('id', $studentId)
            ->where('class_id', $classId)
            ->firstOrFail();

        // Kiểm tra điểm nhập vào
        $validated = $request->validate([
            'attendance_score' => 'nullable|numeric|between:0,10',
            'midterm_score' => 'nullable|numeric|between:0,10',
            'final_score' => 'nullable|numeric|between:0,10',
        ], [
            'attendance_score.between' => 'Điểm chuyên cần phải từ 0 đến 10.',
            'midterm_score.between' => 'Điểm giữa kỳ phải từ 0 đến 10.',
            'final_score.between' => 'Điểm cuối kỳ phải từ 0 đến 10.',
        ]);

        // Lấy điểm giữa kỳ và cuối kỳ
        $midtermScore = $validated['midterm_score'] ?? null;
        $finalScore = $validated['final_score'] ?? null;

        // Tính điểm tổng kết theo tỷ lệ 50% - 50%
        $totalScore = null;

        if ($midtermScore !== null && $finalScore !== null) {
            $totalScore = round(
                ($midtermScore * 0.5) + ($finalScore * 0.5),
                2
            );
        }

        // Lưu điểm hoặc cập nhật điểm
        Grade::updateOrCreate(
            [
                'student_id' => $studentId,
                'class_id' => $classId,
                'subject_id' => $subjectId,
            ],
            [
                'teacher_id' => $teacher->id,
                'attendance_score' => $validated['attendance_score'] ?? null,
                'midterm_score' => $midtermScore,
                'final_score' => $finalScore,
                'total_score' => $totalScore,
            ]
        );

        // Quay lại trang danh sách điểm
        return redirect()
            ->route('teacher.grades.show', [$classId, $subjectId])
            ->with('success', 'Lưu điểm thành công!');
    }
}
