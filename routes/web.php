<?php

use App\Http\Middleware\EnsureTwoFactorConfirmed;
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

Route::middleware(['auth', EnsureTwoFactorConfirmed::class])->get('/', function () {
    return view('dashboard');
})->name('dashboard');
