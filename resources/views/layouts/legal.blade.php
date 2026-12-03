<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <title>@yield('title') · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/cookie-notice.js'])
</head>
<body class="legal-page">
    <header class="legal-header">
        <a href="{{ route('landing') }}" aria-label="PayTrust home">
            <img src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="PayTrust">
        </a>
        <a href="{{ route('landing') }}">Back to PayTrust</a>
    </header>
    <main class="legal-content">
        <p class="legal-eyebrow">PAYTRUST · DEVELOPMENT PREVIEW</p>
        <h1>@yield('title')</h1>
        <p class="legal-updated">Draft for review · Updated {{ now()->toFormattedDateString() }}</p>
        <div class="legal-draft" role="note">
            Draft only. PayTrust's operating legal entity, business address, privacy contact, and final retention rules have not been supplied. Complete and review these details before using this system with real employee or payroll data.
        </div>
        @yield('content')
    </main>
    <footer class="legal-footer">
        <nav aria-label="Legal">
            <a href="{{ route('privacy-policy') }}">Privacy</a>
            <a href="{{ route('terms-of-service') }}">Terms</a>
            <a href="{{ route('cookie-policy') }}">Cookies</a>
        </nav>
        <span>Powered by: <strong>Loadsss</strong></span>
    </footer>
    @include('partials.cookie-notice')
</body>
</html>
