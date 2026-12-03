<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! $user
            || ! $user->must_change_password
            || $request->routeIs(
                'password.change.*',
                'logout',
                'landing',
                'privacy-policy',
                'terms-of-service',
                'cookie-policy'
            )
            || $request->is('health')
        ) {
            return $next($request);
        }

        return redirect()->route('password.change.edit');
    }
}
