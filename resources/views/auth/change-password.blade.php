<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <title>Change your password · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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

            <section class="account-email" aria-labelledby="account-email-label">
                <p class="account-email-label" id="account-email-label">LOGGED-IN ACCOUNT</p>
                <strong>{{ auth()->user()->email }}</strong>
            </section>

            @if ($errors->any())
                <div class="auth-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password.change.update') }}" class="auth-form" data-password-change-form>
                @csrf
                @method('PUT')

                <label for="current_password">Temporary password</label>
                <div class="password-field">
                    <input class="auth-input" id="current_password" name="current_password" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" @enderror>
                    <button class="password-toggle" type="button" aria-controls="current_password" aria-label="Show temporary password" aria-pressed="false" data-password-toggle data-show-label="Show temporary password" data-hide-label="Hide temporary password" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-icon="show"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-icon="hide" hidden><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>

                <label for="password">New password</label>
                <div class="password-field">
                    <input class="auth-input" id="password" name="password" type="password" autocomplete="new-password" aria-describedby="password-requirements" required @error('password') aria-invalid="true" @enderror>
                    <button class="password-toggle" type="button" aria-controls="password" aria-label="Show new password" aria-pressed="false" data-password-toggle data-show-label="Show new password" data-hide-label="Hide new password" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-icon="show"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-icon="hide" hidden><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>
                <p class="auth-footnote" id="password-requirements">Use at least 14 characters with uppercase and lowercase letters, a number, and a symbol. Do not reuse your temporary password.</p>

                <label for="password_confirmation">Confirm new password</label>
                <div class="password-field">
                    <input class="auth-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    <button class="password-toggle" type="button" aria-controls="password_confirmation" aria-label="Show confirmation password" aria-pressed="false" data-password-toggle data-show-label="Show confirmation password" data-hide-label="Hide confirmation password" hidden>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-icon="show"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-icon="hide" hidden><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/><path d="m3 3 18 18"/></svg>
                    </button>
                </div>

                <button class="auth-submit" type="submit">Update password</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="auth-logout-form">
                @csrf
                <button class="text-button" type="submit">Sign out instead</button>
            </form>
        </section>
    </main>
</body>
</html>
