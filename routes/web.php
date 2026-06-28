<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AcademicSetupController;
use App\Http\Controllers\ApplicantController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ClassScheduleController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\MasterFileImportController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (Request $request) => redirect()->route($request->user() ? 'dashboard' : 'login'));

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->middleware('verified')->name('dashboard');
    Route::middleware('role:'.implode(',', [User::ROLE_ADMIN, User::ROLE_REGISTRAR]))->group(function () {
        Route::resource('students', StudentController::class)->except(['show']);
        Route::post('admissions/{admission}/accept', [ApplicantController::class, 'accept'])->name('admissions.accept');
        Route::post('admissions/{admission}/reject', [ApplicantController::class, 'reject'])->name('admissions.reject');
        Route::resource('admissions', ApplicantController::class)->except(['show', 'destroy']);
        Route::get('academic-setup', [AcademicSetupController::class, 'index'])->name('academic-setup.index');
        Route::post('academic-setup/{resource}', [AcademicSetupController::class, 'store'])->name('academic-setup.store');
        Route::patch('academic-setup/{resource}/{id}', [AcademicSetupController::class, 'update'])->name('academic-setup.update');
        Route::delete('academic-setup/{resource}/{id}', [AcademicSetupController::class, 'destroy'])->name('academic-setup.destroy');
        Route::post('enrollment/{enrollment}/cancel', [EnrollmentController::class, 'cancel'])->name('enrollment.cancel');
        Route::resource('enrollment', EnrollmentController::class)->except(['show', 'destroy']);
        Route::resource('faculty', FacultyController::class)->except(['show', 'destroy']);
        Route::resource('schedules', ClassScheduleController::class)->except(['show', 'destroy']);
        Route::get('imports', [MasterFileImportController::class, 'index'])->name('imports.index');
        Route::get('imports/sample/{profile}', [MasterFileImportController::class, 'sample'])->name('imports.sample');
        Route::post('imports/preview', [MasterFileImportController::class, 'preview'])->name('imports.preview');
        Route::post('imports/apply', [MasterFileImportController::class, 'apply'])->name('imports.apply');
    });

    Route::middleware('role:'.implode(',', [User::ROLE_ADMIN, User::ROLE_CASHIER]))->group(function () {
        Route::post('billing/{billing}/payment', [BillingController::class, 'payment'])->name('billing.payment');
        Route::post('billing/{billing}/void', [BillingController::class, 'void'])->name('billing.void');
        Route::resource('billing', BillingController::class)->except(['show', 'destroy']);
    });

    Route::middleware('role:'.implode(',', [User::ROLE_ADMIN, User::ROLE_REGISTRAR, User::ROLE_FACULTY]))->group(function () {
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
        Route::post('grades', [GradeController::class, 'store'])->name('grades.store');
    });

    Route::middleware('role:'.implode(',', [User::ROLE_ADMIN, User::ROLE_REGISTRAR, User::ROLE_CASHIER, User::ROLE_FACULTY]))->group(function () {
        Route::get('reports/{type?}', [ReportController::class, 'index'])->name('reports.index');
    });
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/modules/{module}', [ModuleController::class, 'show'])
        ->whereIn('module', ['students', 'admissions', 'enrollment', 'faculty', 'schedules', 'academic-setup', 'imports', 'billing', 'attendance', 'grades', 'reports'])
        ->name('modules.show');

    Route::middleware('role:'.User::ROLE_STUDENT)
        ->get('/portal/student', [PortalController::class, 'student'])->name('portal.student');
    Route::middleware('role:'.User::ROLE_PARENT)
        ->get('/portal/parent', [PortalController::class, 'parent'])->name('portal.parent');

    Route::middleware('role:'.User::ROLE_ADMIN)->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});

require __DIR__.'/auth.php';
