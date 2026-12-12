<?php

use App\Http\Controllers\Student\PortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('student')->name('student.')->middleware(['auth', 'role:Student'])->group(function (): void {
    Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [PortalController::class, 'profile'])->name('profile');
    Route::patch('/profile', [PortalController::class, 'updateProfile'])->name('profile.update');
    Route::get('/courses', [PortalController::class, 'courses'])->name('courses');
    Route::get('/enrollments', [PortalController::class, 'enrollments'])->name('enrollments');
    Route::post('/enrollments/{subject}', [PortalController::class, 'enroll'])->whereNumber('subject')->name('enrollments.store');
    Route::delete('/enrollments/{subject}', [PortalController::class, 'cancelEnrollment'])->whereNumber('subject')->name('enrollments.destroy');
    Route::get('/timetable', [PortalController::class, 'timetable'])->name('timetable');
    Route::get('/attendance', [PortalController::class, 'attendance'])->name('attendance');
    Route::get('/grades', [PortalController::class, 'grades'])->name('grades');
    Route::get('/notices', [PortalController::class, 'notices'])->name('notices');
    Route::get('/notices/{notice}', [PortalController::class, 'showNotice'])->whereNumber('notice')->name('notices.show');
    Route::get('/password', [PortalController::class, 'password'])->name('password');
    Route::patch('/password', [PortalController::class, 'updatePassword'])->name('password.update');
});
