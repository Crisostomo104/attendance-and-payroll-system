<?php

use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Middleware\EnsureTwoFactorConfirmed;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'hrms-payroll',
    ]);
});

Route::middleware(['auth', 'password.confirm'])->get('/security/two-factor-setup', function () {
    return view('auth.two-factor-setup');
})->name('security.two-factor.setup');

Route::view('/privacy-policy', 'legal.privacy-policy')->name('privacy-policy');
Route::view('/terms-of-service', 'legal.terms-of-service')->name('terms-of-service');
Route::view('/cookie-policy', 'legal.cookie-policy')->name('cookie-policy');

Route::middleware('auth')->group(function () {
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])
        ->name('password.change.edit');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.change.update');
});

Route::view('/', 'landing')->name('landing');

Route::middleware(['auth', EnsureTwoFactorConfirmed::class])->get('/dashboard', function (Request $request) {
    $user = $request->user();
    $canViewEmployees = $user->can('viewAll', Employee::class);
    $canReviewActivations = $user->can('viewAny', Employee::class);

    $activeEmployeesCount = $canViewEmployees
        ? Employee::query()
            ->where('company_id', $user->company_id)
            ->where('status', 'active')
            ->count()
        : null;

    $pendingEmployeeActivationsCount = $canReviewActivations
        ? Employee::query()
            ->where('company_id', $user->company_id)
            ->where('status', 'pending')
            ->when(! $canViewEmployees, fn ($query) => $query->where('created_by', '!=', $user->getKey()))
            ->count()
        : null;

    return view('dashboard', compact('activeEmployeesCount', 'pendingEmployeeActivationsCount'));
})->name('dashboard');

Route::middleware(['auth', EnsureTwoFactorConfirmed::class])->group(function (): void {
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/activate', [EmployeeController::class, 'activate'])->name('employees.activate');
});
