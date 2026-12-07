<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Models\Department;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin')->middleware('auth')->group(function () {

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

    Route::get('/teachers', function () {
        $teachers = Teacher::all();
        $departments = Department::all();

        return view('admin.teachers.index', compact('teachers', 'departments'));
    });

});
