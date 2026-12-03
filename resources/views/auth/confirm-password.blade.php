<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <title>Confirm password · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/paytrust-app-icon-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-panel" aria-labelledby="confirm-title">
            <a class="auth-brand" href="/" aria-label="PayTrust">
                <img class="brand-logo" src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="">
            </a>
            <p class="eyebrow">SENSITIVE ACTION</p>
            <h1 id="confirm-title">Confirm your password</h1>
            <p class="auth-description">For your security, confirm your password before setting up two-step verification.</p>

            @if ($errors->any())
                <div class="auth-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password.confirm.store') }}" class="auth-form">
                @csrf
                <label for="password">Password</label>
                <input class="auth-input" id="password" name="password" type="password" autocomplete="current-password" required autofocus>
                <button class="auth-submit" type="submit">Confirm password</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="auth-back-link" type="submit">Cancel and sign out</button>
            </form>
        </section>
    </main>
</body>
</html>
