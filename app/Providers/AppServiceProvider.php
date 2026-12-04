<?php

namespace App\Providers;

use App\Auth\ThreeMinuteLoginRateLimiter;
use App\Models\Employee;
use App\Models\User;
use App\Policies\EmployeePolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FortifyLoginRateLimiter::class, ThreeMinuteLoginRateLimiter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Employee::class, EmployeePolicy::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::query()
                ->where('email', Str::lower((string) $request->input('email')))
                ->where('is_active', true)
                ->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            if (Hash::needsRehash($user->password)) {
                $user->forceFill([
                    'password' => (string) $request->input('password'),
                ])->save();
            }

            app(FortifyLoginRateLimiter::class)->clear($request);

            return $user;
        });
    }
}
