<?php

namespace App\Http\Middleware;

use App\Auth\ThreeMinuteLoginRateLimiter;
use Closure;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class LoginLockoutResponse
{
    public function __construct(private ThreeMinuteLoginRateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('login.store')) {
            return $next($request);
        }

        $response = $next($request);

        if ($response->getStatusCode() === 422 && $request->expectsJson()) {
            $payload = json_decode((string) $response->getContent(), true);
            $messages = $payload['errors'][Fortify::username()] ?? [];

            if (is_array($messages) && in_array(trans('auth.failed'), $messages, true)) {
                $response->headers->set('X-Login-Failure', 'credentials');

                if ($this->limiter->tooManyAttempts($request)) {
                    return $this->lockoutResponse(
                        $request,
                        $this->limiter->availableIn($request),
                        is_array($payload) ? $payload : [],
                    );
                }
            }
        }

        if ($response->getStatusCode() !== 429) {
            return $response;
        }

        $seconds = max(1, $this->limiter->availableIn($request));
        $this->flashLockoutExpiry($request, $seconds);

        if ($request->expectsJson()) {
            $payload = json_decode((string) $response->getContent(), true);
            $payload = is_array($payload) ? $payload : [];
            $payload['message'] ??= trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]);
            $payload['retry_after'] = $seconds;

            $response = response()->json($payload, 429);
        }

        $response->headers->set('Retry-After', (string) $seconds);

        return $response;
    }

    private function lockoutResponse(Request $request, int $seconds, array $payload): Response
    {
        $seconds = max(1, $seconds);
        $this->flashLockoutExpiry($request, $seconds);
        $payload['message'] = trans('auth.throttle', [
            'seconds' => $seconds,
            'minutes' => (int) ceil($seconds / 60),
        ]);
        $payload['retry_after'] = $seconds;

        return response()->json($payload, 429)
            ->header('Retry-After', (string) $seconds);
    }

    private function flashLockoutExpiry(Request $request, int $seconds): void
    {
        if ($request->hasSession()) {
            $request->session()->flash('login_retry_until', now()->timestamp + $seconds);
        }
    }
}
