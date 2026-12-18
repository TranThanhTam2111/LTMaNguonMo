<?php
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ScheduleRecordsController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\Teacher\ProfileController;
use App\Http\Controllers\PersonalPhotoController;
use App\Models\Department;
use App\Models\CourseOffering;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Notifications\TeachingScheduleCreated;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TeacherController;
Route::get('/', function () {
    if (!auth()->check()) {
        return redirect('/login');
    }

    $role = auth()->user()->role?->name;

    return match ($role) {
        'Admin' => redirect('/admin'),
        'Teacher' => redirect('/teacher'),
        'Student' => redirect('/student'),
        default => abort(403),
    };
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin')->middleware(['auth', 'role:Admin'])->group(function () {

    Route::get('/', function () {
        $studentCount = Student::count();
        $classCount = SchoolClass::count();
        $departmentCount = Department::count();
        $teacherCount = Teacher::count();

        return view('admin.dashboard', compact(
            'studentCount',
            'classCount',
            'departmentCount',
            'teacherCount'
        ));
    });

    Route::view('/profile', 'admin.profile')->name('admin.profile');
    Route::patch('/profile', [AdminProfileController::class, 'update'])->name('admin.profile.update');

    Route::get('/departments', function () {
        $departments = Department::all();
        return view('admin.departments.index', compact('departments'));
    });

    Route::get('/students', [StudentController::class, 'index'])->name('admin.students.index');
    Route::get('/students/create', [StudentController::class, 'create']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::get('/students/{student}/edit', [StudentController::class, 'edit']);
    Route::get('/students/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('admin.students.show');
    Route::put('/students/{student}', [StudentController::class, 'update']);
    Route::delete('/students/{student}', [StudentController::class, 'destroy']);
    Route::patch('/students/{student}/restore', [StudentController::class, 'restore'])->whereNumber('student')->name('admin.students.restore');
        // Quản lý lịch giảng dạy
    Route::resource('schedules', ScheduleController::class)->names([
    'index' => 'admin.schedules.index',
    'create' => 'admin.schedules.create',
    'store' => 'admin.schedules.store',
    'show' => 'admin.schedules.show',
    'edit' => 'admin.schedules.edit',
    'update' => 'admin.schedules.update',
    'destroy' => 'admin.schedules.destroy',
]);
     
// Quản lý giảng viên
    Route::get('/teachers', [TeacherController::class, 'index'])->name('admin.teachers.index');
    Route::get('/teachers/create', [TeacherController::class, 'create']);
    Route::post('/teachers', [TeacherController::class, 'store']);
    Route::get('/teachers/{teacher}/edit', [TeacherController::class, 'edit']);
    Route::put('/teachers/{teacher}', [TeacherController::class, 'update']);
    Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);
    Route::patch('/teachers/{teacher}/restore', [TeacherController::class, 'restore'])->whereNumber('teacher')->name('admin.teachers.restore');

});

// Khu vực dành cho giảng viên
Route::prefix('teacher')->middleware(['auth', 'role:Teacher'])->group(function () {

    // Trang chủ giảng viên
    Route::get('/', function (\Illuminate\Http\Request $request) {
        $scheduleNotices = $request->user()->notifications()
            ->where('type', TeachingScheduleCreated::class)->latest()->orderByDesc('data->schedule_id')->paginate(10);

        $noticeSchedules = Schedule::withoutGlobalScope('active')
            ->addSelect(['offering_status' => CourseOffering::current()->select('status')
                ->whereColumn('course_offerings.class_id', 'schedules.class_id')
                ->whereColumn('course_offerings.subject_id', 'schedules.subject_id')])
            ->where('teacher_id', $request->user()->teacher?->id)
            ->whereIn('id', $scheduleNotices->getCollection()->pluck('data.schedule_id')->filter())
            ->with(['firstSession', 'subject', 'schoolClass'])->get()->keyBy('id');

        return view('teacher.dashboard', compact('scheduleNotices', 'noticeSchedules'));
    });

    Route::get('/schedules', [ScheduleRecordsController::class, 'teacherSchedule'])->name('teacher.schedules.index');
    Route::get('/profile', [ProfileController::class, 'show'])->name('teacher.profile');
    Route::get('/notices/create', [\App\Http\Controllers\Teacher\NoticeController::class, 'create'])->name('teacher.notices.create');
    Route::get('/makeup', [\App\Http\Controllers\Teacher\MakeupController::class, 'index'])->name('teacher.makeup.index');
    Route::post('/makeup', [\App\Http\Controllers\Teacher\MakeupController::class, 'store'])->name('teacher.makeup.store');
    Route::post('/notices', [\App\Http\Controllers\Teacher\NoticeController::class, 'store'])->name('teacher.notices.store');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('teacher.profile.update');
    Route::get('/schedules/{schedule}/attendance', [ScheduleRecordsController::class, 'attendance'])->name('teacher.attendance.show');
    Route::post('/schedules/{schedule}/attendance', [ScheduleRecordsController::class, 'saveAttendance'])->name('teacher.attendance.store');
    Route::patch('/schedules/{schedule}/attendance/{student}/exam-exclusion', [ScheduleRecordsController::class, 'setExamExclusion'])->name('teacher.attendance.exam-exclusion');
    Route::get('/schedules/{schedule}/grades', [ScheduleRecordsController::class, 'grades'])->name('teacher.records.grades');
    Route::get('/schedules/{schedule}/grades/template', [ScheduleRecordsController::class, 'gradeTemplate'])->name('teacher.records.grades.template');
    Route::post('/schedules/{schedule}/grades/import', [ScheduleRecordsController::class, 'previewGradeImport'])->name('teacher.records.grades.import');
    Route::post('/schedules/{schedule}/grades/import/confirm', [ScheduleRecordsController::class, 'confirmGradeImport'])->name('teacher.records.grades.confirm');
    Route::get('/grades/{subject?}', [ScheduleRecordsController::class, 'teacherGradeClasses'])->name('teacher.grades.index');

    // Xem lớp học và môn học được phân công
    Route::get('/assignments', function () {
        $teacher = Teacher::with('classes')
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $classes = $teacher->classes;
        $gradableSubjects = Schedule::opened()->where('teacher_id', $teacher->id)->distinct()->pluck('subject_id');
        $subjects = Subject::whereHas('major', fn ($major) => $major->where('department_id', $teacher->department_id))
            ->orderBy('subject_code')->get();

        return view('teacher.assignments.index', compact(
            'teacher',
            'classes',
            'subjects',
            'gradableSubjects'
        ));
    })->name('teacher.assignments.index');

});

Route::get('/profile/photo', PersonalPhotoController::class)->middleware('auth')->name('profile.photo');

require __DIR__.'/student.php';
require __DIR__.'/management.php';
