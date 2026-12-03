<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f7fb">
    <title>Two-step verification · PayTrust</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-panel" aria-labelledby="challenge-title">
            <a class="auth-brand" href="/" aria-label="PayTrust">
                <span class="brand-mark" aria-hidden="true">P</span>
                <span><strong>PayTrust</strong><small>PEOPLE &amp; PAYROLL</small></span>
            </a>
            <p class="eyebrow">ACCOUNT SECURITY</p>
            <h1 id="challenge-title">Verify it’s you</h1>
            <p class="auth-description">Enter the code from your authenticator app, or use one of your recovery codes.</p>

            @if ($errors->any())
                <div class="auth-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('two-factor.login.store') }}" class="auth-form">
                @csrf
                <label for="code">Authenticator code</label>
                <input class="auth-input" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus>

                <div class="auth-divider"><span>or</span></div>

                <label for="recovery_code">Recovery code</label>
                <input class="auth-input" id="recovery_code" name="recovery_code" type="text" autocomplete="off">

                <button class="auth-submit" type="submit">Verify and sign in</button>
            </form>
            <p class="auth-footnote">Recovery codes can only be used once. Keep them private.</p>
        </section>
    </main>
</body>
</html>
