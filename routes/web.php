<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Models\Department;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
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

    Route::get('/departments', function () {
        $departments = Department::all();
        return view('admin.departments.index', compact('departments'));
    });

    Route::get('/students', [StudentController::class, 'index']);
    Route::get('/students/create', [StudentController::class, 'create']);
    Route::post('/students', [StudentController::class, 'store']);
    Route::get('/students/{student}/edit', [StudentController::class, 'edit']);
    Route::put('/students/{student}', [StudentController::class, 'update']);
    Route::delete('/students/{student}', [StudentController::class, 'destroy']);
    Route::get('/schedules', function () {
        $teachers = Teacher::all();
        $classes = SchoolClass::all();

        return view('admin.schedules.index', compact('teachers', 'classes'));
    });

    // Quản lý giảng viên
    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::get('/teachers/create', [TeacherController::class, 'create']);
    Route::post('/teachers', [TeacherController::class, 'store']);
    Route::get('/teachers/{teacher}/edit', [TeacherController::class, 'edit']);
    Route::put('/teachers/{teacher}', [TeacherController::class, 'update']);
    Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy']);

});
// Khu vực dành cho giảng viên
Route::prefix('teacher')->middleware(['auth', 'role:Teacher'])->group(function () {
    Route::get('/', function () {
        return view('teacher.dashboard');
    });
});

// Khu vực dành cho sinh viên
Route::prefix('student')->middleware(['auth', 'role:Student'])->group(function () {
    Route::get('/', function () {
        return view('student.dashboard');
    });
});