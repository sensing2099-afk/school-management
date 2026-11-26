<?php

use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\ScoreController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeachingPlanController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ---------- ចូលប្រព័ន្ធ (guest) ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/context', [AuthController::class, 'switchContext'])->name('context.switch');
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::put('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ---------- Everyone logged in (data is filtered by role inside controllers) ----------
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::get('/students/export', [StudentController::class, 'export'])->name('students.export');
    Route::get('/students/print', [StudentController::class, 'printProfiles'])->name('students.print');
    Route::get('/students/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show');

    Route::get('/scores/{type}', [ScoreController::class, 'sheet'])->whereIn('type', ['month', 'semester'])->name('scores.sheet');
    Route::get('/scores/{type}/export', [ScoreController::class, 'export'])->whereIn('type', ['month', 'semester'])->name('scores.export');
    Route::get('/attendance', [AttendanceController::class, 'month'])->name('attendance.month');
    Route::get('/attendance/summary', [AttendanceController::class, 'summary'])->name('attendance.summary');

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/ranking', [ReportController::class, 'ranking'])->name('ranking');
        Route::get('/honor', [ReportController::class, 'honor'])->name('honor');
        Route::get('/card', [ReportController::class, 'reportCard'])->name('card');
        Route::get('/statistics', [ReportController::class, 'statistics'])->name('statistics');
        Route::get('/compare', [ReportController::class, 'compareSemesters'])->name('compare');
    });

    // ---------- Teachers and above: enter data ----------
    Route::middleware('role:super_admin,school_admin,teacher')->group(function () {
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::get('/students/import', [StudentController::class, 'importForm'])->name('students.import.form');
        Route::get('/students/import/template', [StudentController::class, 'template'])->name('students.import.template');
        Route::post('/students/import', [StudentController::class, 'import'])->name('students.import');

        Route::post('/scores/{type}', [ScoreController::class, 'save'])->whereIn('type', ['month', 'semester'])->name('scores.save');
        Route::post('/attendance', [AttendanceController::class, 'save'])->name('attendance.save');
        Route::post('/attendance/holiday', [AttendanceController::class, 'toggleHoliday'])->name('attendance.holiday');

        Route::resource('plans', TeachingPlanController::class);
    });

    // ---------- School admin + super admin ----------
    Route::middleware('role:super_admin,school_admin')->group(function () {
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::post('/students/{id}/restore', [StudentController::class, 'restore'])->name('students.restore');

        Route::get('/school', [SchoolController::class, 'profile'])->name('school.profile');
        Route::get('/schools/{school}/edit', [SchoolController::class, 'edit'])->name('schools.edit');
        Route::put('/schools/{school}', [SchoolController::class, 'update'])->name('schools.update');

        Route::resource('users', UserController::class)->except('show');
        Route::post('/users/{user}/status', [UserController::class, 'status'])->name('users.status');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset');

        Route::resource('teachers', TeacherController::class)->except('show');

        Route::get('/years', [AcademicYearController::class, 'index'])->name('years.index');
        Route::post('/years', [AcademicYearController::class, 'store'])->name('years.store');
        Route::put('/years/{year}', [AcademicYearController::class, 'update'])->name('years.update');
        Route::post('/years/{year}/archive', [AcademicYearController::class, 'archive'])->name('years.archive');
        Route::delete('/years/{year}', [AcademicYearController::class, 'destroy'])->name('years.destroy');

        Route::get('/classrooms', [ClassroomController::class, 'index'])->name('classrooms.index');
        Route::post('/classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::put('/classrooms/{classroom}', [ClassroomController::class, 'update'])->name('classrooms.update');
        Route::delete('/classrooms/{classroom}', [ClassroomController::class, 'destroy'])->name('classrooms.destroy');
        Route::get('/classrooms/{classroom}/subjects', [ClassroomController::class, 'subjects'])->name('classrooms.subjects');
        Route::post('/classrooms/{classroom}/subjects', [ClassroomController::class, 'saveSubjects'])->name('classrooms.subjects.save');
        Route::get('/classrooms/{classroom}/promote', [ClassroomController::class, 'promoteForm'])->name('classrooms.promote.form');
        Route::post('/classrooms/{classroom}/promote', [ClassroomController::class, 'promote'])->name('classrooms.promote');

        Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
        Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/holidays', [SettingController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/settings/holidays/{holiday}', [SettingController::class, 'destroyHoliday'])->name('holidays.destroy');

        Route::get('/logs', [SystemController::class, 'logs'])->name('logs');
    });

    // ---------- Super admin only ----------
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
        Route::get('/schools/create', [SchoolController::class, 'create'])->name('schools.create');
        Route::post('/schools', [SchoolController::class, 'store'])->name('schools.store');
        Route::delete('/schools/{school}', [SchoolController::class, 'destroy'])->name('schools.destroy');

        Route::get('/system', [SystemController::class, 'index'])->name('system.index');
        Route::put('/system', [SystemController::class, 'saveSettings'])->name('system.save');
        Route::get('/system/backup', [SystemController::class, 'backup'])->name('system.backup');
        Route::post('/system/restore', [SystemController::class, 'restore'])->name('system.restore');
    });
});
