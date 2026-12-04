<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\IdMakerController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrTokenController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'hrms-payroll',
    ]);
});

Route::view('/privacy-policy', 'legal.privacy-policy')->name('privacy-policy');
Route::view('/terms-of-service', 'legal.terms-of-service')->name('terms-of-service');
Route::view('/cookie-policy', 'legal.cookie-policy')->name('cookie-policy');

Route::middleware('auth')->group(function () {
    Route::post('/session/ping', fn () => response()->noContent())->name('session.ping');
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])
        ->name('password.change.edit');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.change.update');
});

Route::view('/', 'landing')->name('landing');

Route::middleware(['auth'])->get('/dashboard', DashboardController::class)->name('dashboard');

Route::middleware(['auth'])->group(function (): void {
    Route::get('/my-profile', [ProfileController::class, 'show'])->name('employees.self-profile');
    Route::put('/my-profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/my-profile/photo/{user}', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::delete('/my-profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::post('/my-profile/id-request', [ProfileController::class, 'requestId'])->name('profile.id-request');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/activate', [EmployeeController::class, 'activate'])->name('employees.activate');
    Route::get('/employees/{employee}/qr', [QrTokenController::class, 'show'])->name('employees.qr.show');
    Route::post('/employees/{employee}/qr', [QrTokenController::class, 'issue'])->name('employees.qr.issue');

    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    Route::post('/positions', [DepartmentController::class, 'storePosition'])->name('positions.store');
    Route::delete('/positions/{position}', [DepartmentController::class, 'destroyPosition'])->name('positions.destroy');

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/{sessionPublicId}/time-out', [AttendanceController::class, 'fillMissingTimeOut'])->name('attendance.missing-timeout');

    Route::get('/id-maker', [IdMakerController::class, 'index'])->name('id-maker.index');
    Route::get('/id-maker/{user}', [IdMakerController::class, 'show'])->name('id-maker.show');
    Route::post('/id-maker/{user}/issue', [IdMakerController::class, 'issue'])->name('id-maker.issue');

    Route::get('/kiosk', [KioskController::class, 'show'])->name('kiosk.show');
    Route::post('/kiosk/scan', [KioskController::class, 'scan'])->name('kiosk.scan');
});
