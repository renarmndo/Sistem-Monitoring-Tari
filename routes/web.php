<?php

use App\Http\Controllers\Admin\AssessmentController as AdminAssessmentController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DanceClassController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Student\AssessmentController as StudentAssessmentController;
use App\Http\Controllers\Student\ClassCatalogController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\EnrollmentController as StudentEnrollmentController;
use App\Http\Controllers\Student\MyClassController as StudentMyClassController;
use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Http\Controllers\Teacher\AssessmentController as TeacherAssessmentController;
use App\Http\Controllers\Teacher\ClassController as TeacherClassController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\ScheduleController as TeacherScheduleController;
use App\Http\Controllers\Teacher\StudentController as TeacherStudentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'landing'])->name('public.landing');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'active', 'role:superadmin'])
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::resource('teachers', TeacherController::class)->except(['show']);
        Route::patch('/teachers/{teacher}/toggle-active', [TeacherController::class, 'toggleActive'])->name('teachers.toggle-active');
        Route::put('/teachers/{teacher}/password', [TeacherController::class, 'updatePassword'])->name('teachers.password');

        Route::resource('students', StudentController::class)->except(['destroy']);
        Route::patch('/students/{student}/toggle-active', [StudentController::class, 'toggleActive'])->name('students.toggle-active');
        Route::put('/students/{student}/password', [StudentController::class, 'updatePassword'])->name('students.password');

        Route::resource('classes', DanceClassController::class)
            ->except(['show'])
            ->parameters(['classes' => 'class']);
        Route::patch('/classes/{class}/archive', [DanceClassController::class, 'archive'])->name('classes.archive');

        Route::resource('schedules', ScheduleController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/enrollments', [AdminEnrollmentController::class, 'index'])->name('enrollments.index');
        Route::patch('/enrollments/{enrollment}/approve', [AdminEnrollmentController::class, 'approve'])->name('enrollments.approve');
        Route::patch('/enrollments/{enrollment}/reject', [AdminEnrollmentController::class, 'reject'])->name('enrollments.reject');

        Route::get('/assessments/classes/{class}/students', [AdminAssessmentController::class, 'students'])->name('assessments.students');
        Route::resource('assessments', AdminAssessmentController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');

        Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    });

Route::prefix('teacher')
    ->name('teacher.')
    ->middleware(['auth', 'active', 'role:teacher'])
    ->group(function (): void {
        Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
        Route::get('/classes', [TeacherClassController::class, 'index'])->name('classes.index');
        Route::get('/classes/{class:slug}', [TeacherClassController::class, 'show'])->name('classes.show');
        Route::get('/schedules', [TeacherScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/students', [TeacherStudentController::class, 'index'])->name('students.index');
        Route::get('/assessments', [TeacherAssessmentController::class, 'index'])->name('assessments.index');
        Route::post('/assessments', [TeacherAssessmentController::class, 'store'])->name('assessments.store');
        Route::put('/assessments/{assessment}', [TeacherAssessmentController::class, 'update'])->name('assessments.update');
    });

Route::prefix('student')
    ->name('student.')
    ->middleware(['auth', 'active', 'role:student'])
    ->group(function (): void {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/classes', [ClassCatalogController::class, 'index'])->name('classes.index');
        Route::get('/classes/{class:slug}', [ClassCatalogController::class, 'show'])->name('classes.show');
        Route::get('/enrollments', [StudentEnrollmentController::class, 'index'])->name('enrollments.index');
        Route::post('/enrollments', [StudentEnrollmentController::class, 'store'])->name('enrollments.store');
        Route::get('/my-classes', [StudentMyClassController::class, 'index'])->name('my-classes.index');
        Route::get('/schedules', [StudentScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/assessments', [StudentAssessmentController::class, 'index'])->name('assessments.index');
    });
