<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <title>Change your password · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/cookie-notice.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-panel" aria-labelledby="password-change-title">
            <a class="auth-brand" href="{{ route('landing') }}" aria-label="PayTrust">
                <img class="brand-logo" src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="">
            </a>
            <p class="eyebrow">ACCOUNT SECURITY</p>
            <h1 id="password-change-title">Change your temporary password</h1>
            <p class="auth-description">Set a new password before continuing to your workspace.</p>

            @if ($errors->any())
                <div class="auth-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password.change.update') }}" class="auth-form">
                @csrf
                @method('PUT')

                <label for="current_password">Temporary password</label>
                <input class="auth-input" id="current_password" name="current_password" type="password" autocomplete="current-password" required>

                <label for="password">New password</label>
                <input class="auth-input" id="password" name="password" type="password" autocomplete="new-password" aria-describedby="password-requirements" required>
                <p class="auth-footnote" id="password-requirements">Use at least 14 characters with uppercase and lowercase letters, a number, and a symbol. Do not reuse your temporary password.</p>

                <label for="password_confirmation">Confirm new password</label>
                <input class="auth-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

                <button class="auth-submit" type="submit">Update password</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="auth-logout-form">
                @csrf
                <button class="text-button" type="submit">Sign out instead</button>
            </form>
            <p class="auth-footnote">
                Review our <a href="{{ route('privacy-policy') }}">Privacy Policy</a> and
                <a href="{{ route('terms-of-service') }}">Terms of Service</a>.
            </p>
        </section>
    </main>
    @include('partials.cookie-notice')
</body>
</html>
