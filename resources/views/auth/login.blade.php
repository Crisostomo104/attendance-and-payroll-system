<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <title>Sign in · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/paytrust-app-icon-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (config('turnstile.enabled') && filled(config('turnstile.site_key')))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</head>
<body class="auth-page">
    @php
        $turnstileRequired = config('turnstile.enabled');
        $turnstileConfigured = filled(config('turnstile.site_key')) && filled(config('turnstile.secret_key'));
        $loginRetryAfter = max(0, (int) session('login_retry_until', 0) - now()->timestamp);
    @endphp
    <main class="auth-shell">
        <section class="auth-panel" aria-labelledby="login-title">
            <a class="auth-brand" href="/" aria-label="PayTrust">
                <img class="brand-logo" src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="">
            </a>
            <p class="eyebrow">SECURE WORKSPACE</p>
            <h1 id="login-title">Welcome back</h1>
            <p class="auth-description">Sign in to continue to your organization’s workspace.</p>

            <div class="auth-alert"
                 role="alert"
                 data-auth-login-error
                 @if (! $errors->any()) hidden @endif>{{ $errors->first() }}</div>

            <form method="POST"
                  action="{{ route('login') }}"
                  class="auth-form"
                  data-auth-login-form
                  data-turnstile-required="{{ $turnstileRequired ? 'true' : 'false' }}"
                  data-turnstile-configured="{{ $turnstileConfigured ? 'true' : 'false' }}"
                  data-login-retry-after="{{ $loginRetryAfter }}"
                  data-dashboard-url="{{ route('dashboard') }}"
                  data-success-url="{{ session('url.intended', route('dashboard')) }}">
                @csrf
                <label for="email">Work email <span class="required-asterisk" aria-hidden="true">*</span></label>
                <input class="auth-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus @error('email') @if ($message !== trans('auth.failed')) aria-invalid="true" @endif @enderror>

                <label for="password">Password <span class="required-asterisk" aria-hidden="true">*</span></label>
                <div class="password-field">
                    <input class="auth-input" id="password" name="password" type="password" autocomplete="current-password" required @error('email') @if ($message === trans('auth.failed')) aria-invalid="true" @endif @enderror @error('password') aria-invalid="true" @enderror>
                    <button class="password-toggle" type="button" aria-controls="password" aria-label="Show password" aria-pressed="false" data-password-toggle data-show-label="Show password" data-hide-label="Hide password" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-icon="show"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-icon="hide" hidden><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>

                <label class="auth-checkbox">
                    <input type="checkbox" name="remember" value="1">
                    <span>Keep me signed in on this device</span>
                </label>

                @if ($turnstileRequired && $turnstileConfigured)
                    <div class="turnstile-widget" aria-label="Cloudflare verification">
                        <div class="cf-turnstile"
                             data-sitekey="{{ config('turnstile.site_key') }}"
                             data-action="{{ config('turnstile.action') }}"
                             data-callback="payTrustTurnstileVerified"
                             data-expired-callback="payTrustTurnstileExpired"
                             data-error-callback="payTrustTurnstileError"
                             data-theme="light"></div>
                    </div>
                    <p class="turnstile-status" id="turnstile-status" data-turnstile-status role="status" aria-live="polite">
                        Complete Cloudflare verification to enable sign in.
                    </p>
                @elseif ($turnstileRequired)
                    <div class="auth-alert" role="alert">Sign-in verification is not configured. Contact your administrator.</div>
                @endif

                <button class="auth-submit"
                        type="submit"
                        data-auth-login-submit
                        @if ($turnstileRequired && $turnstileConfigured) aria-describedby="turnstile-status" @endif
                        @disabled($turnstileRequired)>Sign in</button>
            </form>
            <p class="auth-footnote">
                Account access is managed by your PayTrust administrator.
                Read our <a href="{{ route('privacy-policy') }}">Privacy Policy</a> and
                <a href="{{ route('terms-of-service') }}">Terms of Service</a> and
                <a href="{{ route('cookie-policy') }}">Cookie Policy</a>.
            </p>
        </section>
    </main>
</body>
</html>
