<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RejectCrLfLoginEmail
{
    public function handle(Request $request, Closure $next): Response
    {
        $email = $request->input('email');

        if ($request->routeIs('login.store')
            && is_string($email)
            && (str_contains($email, "\r") || str_contains($email, "\n"))) {
            throw ValidationException::withMessages([
                'email' => 'The email field must not contain line breaks.',
            ]);
        }

        return $next($request);
    }
}
