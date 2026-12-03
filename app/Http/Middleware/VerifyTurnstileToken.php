<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class VerifyTurnstileToken
{
    private const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('turnstile.enabled') || ! $request->routeIs('login.store')) {
            return $next($request);
        }

        $token = $request->input('cf-turnstile-response');

        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            throw ValidationException::withMessages([
                'turnstile' => 'Complete the Cloudflare verification before signing in.',
            ]);
        }

        $siteKey = config('turnstile.site_key');
        $secretKey = config('turnstile.secret_key');
        $expectedHostname = config('turnstile.hostname');
        $enforceContext = config('turnstile.enforce_context');

        if (blank($siteKey) || blank($secretKey) || ($enforceContext && blank($expectedHostname))) {
            report(new RuntimeException('Cloudflare Turnstile sign-in verification is not configured.'));
            abort(503, 'Sign-in verification is unavailable. Contact your administrator.');
        }

        try {
            $siteverifyRequest = Http::asForm()
                ->connectTimeout(3)
                ->timeout(5);

            $caBundle = config('turnstile.ca_bundle');

            if (is_string($caBundle) && $caBundle !== '') {
                $siteverifyRequest->withOptions(['verify' => $caBundle]);
            }

            $response = $siteverifyRequest->post(self::SITEVERIFY_URL, [
                'secret' => $secretKey,
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);
        } catch (ConnectionException) {
            report(new RuntimeException('Cloudflare Turnstile could not be reached.'));
            abort(503, 'Sign-in verification is temporarily unavailable. Try again shortly.');
        }

        if (! $response->successful()) {
            report(new RuntimeException(
                'Cloudflare Turnstile returned HTTP '.$response->status().'.'
            ));
            abort(503, 'Sign-in verification is temporarily unavailable. Try again shortly.');
        }

        $verification = $response->json();
        $valid = is_array($verification) && ($verification['success'] ?? false) === true;

        if ($valid && $enforceContext) {
            $valid = is_string($verification['hostname'] ?? null)
                && hash_equals((string) $expectedHostname, $verification['hostname'])
                && is_string($verification['action'] ?? null)
                && hash_equals((string) config('turnstile.action'), $verification['action']);
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'turnstile' => 'Cloudflare could not verify this sign-in. Please try again.',
            ]);
        }

        return $next($request);
    }
}
