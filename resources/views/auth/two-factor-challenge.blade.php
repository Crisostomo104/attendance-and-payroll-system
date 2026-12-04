<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <title>Two-step verification · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/paytrust-app-icon-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-panel" aria-labelledby="challenge-title">
            <a class="auth-brand" href="/" aria-label="PayTrust">
                <img class="brand-logo" src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="">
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
                <input class="auth-input" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus @error('code') aria-invalid="true" @enderror>

                <div class="auth-divider"><span>or</span></div>

                <label for="recovery_code">Recovery code</label>
                <input class="auth-input" id="recovery_code" name="recovery_code" type="text" autocomplete="off" @error('recovery_code') aria-invalid="true" @enderror>

                <button class="auth-submit" type="submit">Verify and sign in</button>
            </form>
            <p class="auth-footnote">Recovery codes can only be used once. Keep them private.</p>
        </section>
    </main>
</body>
</html>
