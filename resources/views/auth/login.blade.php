<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f7fb">
    <title>Sign in · PayTrust</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (config('turnstile.enabled') && filled(config('turnstile.site_key')))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-panel" aria-labelledby="login-title">
            <a class="auth-brand" href="/" aria-label="PayTrust">
                <span class="brand-mark" aria-hidden="true">P</span>
                <span><strong>PayTrust</strong><small>PEOPLE &amp; PAYROLL</small></span>
            </a>
            <p class="eyebrow">SECURE WORKSPACE</p>
            <h1 id="login-title">Welcome back</h1>
            <p class="auth-description">Sign in to continue to your organization’s workspace.</p>

            @if ($errors->any())
                <div class="auth-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="auth-form">
                @csrf
                <label for="email">Work email</label>
                <input class="auth-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>

                <label for="password">Password</label>
                <input class="auth-input" id="password" name="password" type="password" autocomplete="current-password" required>

                <label class="auth-checkbox">
                    <input type="checkbox" name="remember" value="1">
                    <span>Keep me signed in on this device</span>
                </label>

                @if (config('turnstile.enabled') && filled(config('turnstile.site_key')) && filled(config('turnstile.secret_key')))
                    <div class="turnstile-widget" aria-label="Cloudflare verification">
                        <div class="cf-turnstile"
                             data-sitekey="{{ config('turnstile.site_key') }}"
                             data-action="{{ config('turnstile.action') }}"
                             data-theme="light"></div>
                    </div>
                @elseif (config('turnstile.enabled'))
                    <div class="auth-alert" role="alert">Sign-in verification is not configured. Contact your administrator.</div>
                @endif

                <button class="auth-submit" type="submit" @disabled(config('turnstile.enabled') && (! filled(config('turnstile.site_key')) || ! filled(config('turnstile.secret_key'))))>Sign in</button>
            </form>
            <p class="auth-footnote">Account access is managed by your PayTrust administrator.</p>
        </section>
    </main>
</body>
</html>
