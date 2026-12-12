
<?php

use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\Teacher\GradeController;
use App\Models\Department;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Schedule;
use Illuminate\Support\Facades\Route;

// Trang chủ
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

// Đăng nhập và đăng xuất
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


// ======================================
// KHU VỰC DÀNH CHO ADMIN
// ======================================

Route::prefix('admin')->middleware(['auth', 'role:Admin'])->group(function () {

    // Trang chủ Admin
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

    // Quản lý khoa
    Route::get('/departments', function () {
        $departments = Department::all();
        return view('admin.departments.index', compact('departments'));
    });

    // Quản lý sinh viên
    Route::get('/students', [StudentController::class, 'index']);
    Route::get('/students/create', [StudentController::class, 'create']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::get('/students/{student}/edit', [StudentController::class, 'edit']);
    Route::put('/students/{student}', [StudentController::class, 'update']);
    Route::delete('/students/{student}', [StudentController::class, 'destroy']);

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
    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::get('/teachers/create', [TeacherController::class, 'create']);
    Route::post('/teachers', [TeacherController::class, 'store']);
    Route::get('/teachers/{teacher}/edit', [TeacherController::class, 'edit']);
    Route::put('/teachers/{teacher}', [TeacherController::class, 'update']);
    Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);

});


// ======================================
// KHU VỰC DÀNH CHO GIẢNG VIÊN
// ======================================

Route::prefix('teacher')->middleware(['auth', 'role:Teacher'])->group(function () {

    // Trang chủ giảng viên
    Route::get('/', function () {
        return view('teacher.dashboard');
    });

    // Xem lịch giảng dạy
    Route::get('/schedules', function () {
        $teacher = Teacher::where('user_id', auth()->id())->firstOrFail();

        $schedules = Schedule::with(['schoolClass', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->orderBy('day_of_week')
            ->orderBy('start_period')
            ->get();

        return view('teacher.schedules.index', compact('schedules'));
    })->name('teacher.schedules.index');

    // Xem lớp học và môn học được phân công
    Route::get('/assignments', function () {
        $teacher = Teacher::with(['classes', 'subjects'])
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $classes = $teacher->classes;
        $subjects = $teacher->subjects;

        return view('teacher.assignments.index', compact(
            'teacher',
            'classes',
            'subjects'
        ));
    })->name('teacher.assignments.index');

    // Quản lý điểm
    Route::get('/grades', [GradeController::class, 'index'])
        ->name('teacher.grades.index');

    // Xem danh sách sinh viên và điểm
    Route::get('/grades/{classId}/{subjectId}', [GradeController::class, 'show'])
        ->name('teacher.grades.show');

    // Nhập điểm và sửa điểm
    Route::post(
        '/grades/{classId}/{subjectId}/{studentId}',
        [GradeController::class, 'save']
    )->name('teacher.grades.save');

});


// ======================================
// KHU VỰC DÀNH CHO SINH VIÊN
// ======================================

Route::prefix('student')->middleware(['auth', 'role:Student'])->group(function () {

    Route::get('/', function () {
        return view('student.dashboard');
    });

});
