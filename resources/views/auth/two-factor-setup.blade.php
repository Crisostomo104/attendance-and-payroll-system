<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <title>Two-step verification setup · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/paytrust-app-icon-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    @php
        $user = auth()->user();
        $twoFactorConfigured = filled($user->two_factor_secret);
        $twoFactorConfirmed = $user->hasEnabledTwoFactorAuthentication();
    @endphp
    <main class="auth-shell">
        <section class="auth-panel auth-panel-wide" aria-labelledby="setup-title">
            <a class="auth-brand" href="/" aria-label="PayTrust">
                <img class="brand-logo" src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="">
            </a>
            <p class="eyebrow">REQUIRED ACCOUNT SECURITY</p>
            <h1 id="setup-title">Set up two-step verification</h1>
            <p class="auth-description">Use an authenticator app to protect access to your PayTrust account. Your workspace stays locked until setup is confirmed.</p>

            @if (! $twoFactorConfigured)
                <div class="security-note">
                    <strong>Before you begin</strong>
                    <p>Install an authenticator app on a device you control. Keep that device and your recovery codes private.</p>
                </div>
                <form method="POST" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <button class="auth-submit" type="submit">Start secure setup</button>
                </form>
            @elseif (! $twoFactorConfirmed)
                <div class="security-note">
                    <strong>1. Add this key to your authenticator app</strong>
                    <p>Reveal the key only when you are ready to enter it into your authenticator app. Do not share it.</p>
                </div>
                <button class="auth-secondary" type="button" data-load-secret data-url="{{ route('two-factor.secret-key') }}" data-target="two-factor-secret">Reveal setup key</button>
                <p class="secret-key-wrap"><code id="two-factor-secret" class="secret-key" aria-live="polite">Setup key hidden</code></p>

                <div class="security-note">
                    <strong>2. Confirm a current code</strong>
                    <p>Enter the six-digit code shown in your authenticator app to finish enabling two-step verification.</p>
                </div>
                @if ($errors->any())
                    <div class="auth-alert" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="auth-form">
                    @csrf
                    <label for="code">Authenticator code</label>
                    <input class="auth-input" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required @error('code') aria-invalid="true" @enderror>
                    <button class="auth-submit" type="submit">Confirm and enable</button>
                </form>
                <p class="auth-inline-status" data-two-factor-status role="status" aria-live="polite"></p>
            @else
                <div class="security-note security-note-success">
                    <strong>Two-step verification is active</strong>
                    <p>Save your recovery codes in a secure place. Each code can be used once if you lose access to your authenticator.</p>
                </div>
                <button class="auth-secondary" type="button" data-load-recovery-codes data-url="{{ route('two-factor.recovery-codes') }}" data-target="recovery-codes">Show recovery codes</button>
                <ul class="recovery-code-list" id="recovery-codes" aria-live="polite"></ul>
                <p class="auth-inline-status" data-two-factor-status role="status" aria-live="polite"></p>
                <a class="auth-submit auth-submit-link" href="{{ route('dashboard') }}">Continue to PayTrust</a>
            @endif
        </section>
    </main>
</body>
</html>
