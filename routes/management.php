<?php

use App\Http\Controllers\Admin\AcademicReportController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\NoticeController;
use App\Http\Controllers\ScheduleRecordsController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:Admin'])->group(function (): void {
    Route::get('/makeup', [\App\Http\Controllers\Admin\MakeupController::class, 'index'])->name('makeup.index');
    Route::patch('/makeup/{proposal}', [\App\Http\Controllers\Admin\MakeupController::class, 'update'])->name('makeup.update');
    Route::get('/classes', [CatalogController::class, 'classes'])->name('classes.index');
    Route::get('/classes/create', [CatalogController::class, 'classForm'])->name('classes.create');
    Route::post('/classes', [CatalogController::class, 'saveClass'])->name('classes.store');
    Route::get('/classes/{schoolClass}/edit', [CatalogController::class, 'classForm'])->name('classes.edit');
    Route::patch('/classes/{schoolClass}', [CatalogController::class, 'saveClass'])->name('classes.update');
    Route::delete('/classes/{schoolClass}', [CatalogController::class, 'deleteClass'])->name('classes.destroy');
    Route::patch('/classes/{schoolClass}/restore', [CatalogController::class, 'restoreClass'])->whereNumber('schoolClass')->name('classes.restore');

    Route::get('/subjects', [CatalogController::class, 'subjects'])->name('subjects.index');
    Route::get('/subjects/create', [CatalogController::class, 'subjectForm'])->name('subjects.create');
    Route::post('/subjects', [CatalogController::class, 'saveSubject'])->name('subjects.store');
    Route::get('/subjects/{subject}/edit', [CatalogController::class, 'subjectForm'])->name('subjects.edit');
    Route::patch('/subjects/{subject}', [CatalogController::class, 'saveSubject'])->name('subjects.update');
    Route::delete('/subjects/{subject}', [CatalogController::class, 'deleteSubject'])->name('subjects.destroy');
    Route::patch('/subjects/{subject}/restore', [CatalogController::class, 'restoreSubject'])->whereNumber('subject')->name('subjects.restore');

    Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
    Route::redirect('/enrollments/capacities', '/admin/enrollments');
    Route::patch('/enrollments/{schoolClass}/{subject}/settings', [EnrollmentController::class, 'settings'])->name('enrollments.settings');
    Route::patch('/enrollments/{schoolClass}/{subject}/decision', [EnrollmentController::class, 'decision'])->name('enrollments.decision');

    Route::get('/attendance', [AcademicReportController::class, 'attendance'])->name('attendance.index');
    Route::get('/grades', [AcademicReportController::class, 'grades'])->name('grades.index');
    Route::get('/schedules/{schedule}/grade-deadline', [ScheduleRecordsController::class, 'gradeDeadline'])->name('records.grades.deadline.show');
    Route::patch('/schedules/{schedule}/grade-deadline', [ScheduleRecordsController::class, 'setGradeDeadline'])->name('records.grades.deadline');

    Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
    Route::get('/notices/create', [NoticeController::class, 'form'])->name('notices.create');
    Route::post('/notices', [NoticeController::class, 'save'])->name('notices.store');
    Route::get('/notices/{notice}/edit', [NoticeController::class, 'form'])->name('notices.edit');
    Route::patch('/notices/{notice}', [NoticeController::class, 'save'])->name('notices.update');
    Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->name('notices.destroy');
    Route::patch('/notices/{notice}/restore', [NoticeController::class, 'restore'])->whereNumber('notice')->name('notices.restore');

    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/create', [AccountController::class, 'form'])->name('accounts.create');
    Route::post('/accounts', [AccountController::class, 'save'])->name('accounts.store');
    Route::get('/accounts/{account}/edit', [AccountController::class, 'form'])->name('accounts.edit');
    Route::patch('/accounts/{account}', [AccountController::class, 'save'])->name('accounts.update');
    Route::patch('/accounts/{account}/status', [AccountController::class, 'status'])->name('accounts.status');
});
