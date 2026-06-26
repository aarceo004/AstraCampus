<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (Request $request) => redirect()->route($request->user() ? 'dashboard' : 'login'));

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->middleware('verified')->name('dashboard');
    Route::middleware('role:'.implode(',', [User::ROLE_ADMIN, User::ROLE_REGISTRAR]))->resource('students', StudentController::class)->except(['show']);
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/modules/{module}', [ModuleController::class, 'show'])
        ->whereIn('module', ['students', 'admissions', 'enrollment', 'academic-setup', 'billing', 'attendance', 'grades', 'reports'])
        ->name('modules.show');

    Route::middleware('role:'.User::ROLE_STUDENT)
        ->get('/portal/student', [ModuleController::class, 'show'])->defaults('module', 'student-portal')->name('portal.student');
    Route::middleware('role:'.User::ROLE_PARENT)
        ->get('/portal/parent', [ModuleController::class, 'show'])->defaults('module', 'parent-portal')->name('portal.parent');

    Route::middleware('role:'.User::ROLE_ADMIN)->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});

require __DIR__.'/auth.php';
