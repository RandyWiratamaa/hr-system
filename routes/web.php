<?php

use App\Http\Controllers\AttendanceComparisonController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceImportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ScheduleImportController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware('role:super_user')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('shifts', ShiftController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('schedules', ScheduleController::class)->except(['index', 'show']);
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/punches', [AttendanceController::class, 'punches'])->name('attendance.punches');
        Route::get('/summaries', [AttendanceController::class, 'summaries'])->name('attendance.summaries');
        Route::get('/imports/template', [AttendanceImportController::class, 'template'])->name('imports.template');
        Route::get('/imports', [AttendanceImportController::class, 'create'])->name('imports.create');
        Route::post('/imports', [AttendanceImportController::class, 'store'])->name('imports.store');
        Route::resource('users', UserManagementController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware('role:administrator,super_user')->group(function () {
        Route::resource('employees', EmployeeController::class)->except(['show']);
        Route::get('/attendance-comparison', [AttendanceComparisonController::class, 'index'])->name('attendance.comparison');
    });

    Route::middleware('role:unit_user,super_user')->group(function () {
        Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/schedules/template', [ScheduleImportController::class, 'template'])->name('schedules.template');
        Route::post('/schedules/import', [ScheduleImportController::class, 'store'])->name('schedules.import');
    });
});
