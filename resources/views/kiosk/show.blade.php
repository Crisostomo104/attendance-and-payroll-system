<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>QR Scanner Kiosk · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/kiosk.js'])
</head>
<body class="kiosk-body">
    <div class="kiosk-shell" data-kiosk-root data-scan-url="{{ route('kiosk.scan') }}">
        <header class="kiosk-topbar">
            <div class="kiosk-brand">
                <img src="{{ asset('images/paytrust-app-icon.svg') }}" alt="">
                <span>PayTrust Kiosk · Attendance Scanner</span>
            </div>
            <div class="kiosk-topbar-right">
                <span class="kiosk-live-dot"></span>
                <span>Live · Asia/Manila</span>
                <a class="kiosk-back-link" href="{{ route('attendance.index') }}">Back to Attendance</a>
            </div>
        </header>

        <main class="kiosk-grid">
            <section class="kiosk-clock-panel">
                <p class="kiosk-clock" data-kiosk-clock>--:--:--</p>
                <p class="kiosk-date" data-kiosk-date>Loading date...</p>

                <div class="kiosk-scan-box">
                    <p class="kiosk-scan-title">Scan your QR ID card</p>
                    <p class="kiosk-scan-sub">I-scan ang iyong QR ID card dito</p>
                    <form data-kiosk-form>
                        <input
                            class="kiosk-input"
                            type="text"
                            name="token"
                            data-kiosk-input
                            autocomplete="off"
                            placeholder="Waiting for QR scanner..."
                            aria-label="QR scanner input"
                            autofocus
                        >
                        <button class="kiosk-submit" type="submit">Submit scan</button>
                    </form>
                </div>
            </section>

            <section class="kiosk-result-panel" data-kiosk-result-card aria-live="polite">
                <span class="kiosk-result-badge" data-kiosk-result-badge>READY</span>
                <h1 class="kiosk-result-name" data-kiosk-result-name>Scan your QR ID card</h1>
                <p class="kiosk-result-message" data-kiosk-result-message>I-scan ang iyong ID card sa scanner.</p>
            </section>

            <aside class="kiosk-feed-panel">
                <h2>Recent scans</h2>
                <div class="kiosk-feed" data-kiosk-feed>
                    @forelse ($recentScans as $scan)
                        <div class="kiosk-feed-row">
                            <div>
                                <strong>{{ $scan['name'] }}</strong>
                                <small>{{ $scan['time_local'] }}</small>
                            </div>
                            <span class="kiosk-feed-pill kiosk-pill-{{ strtolower($scan['type']) }}">{{ $scan['type'] }}</span>
                        </div>
                    @empty
                        <p class="kiosk-feed-empty" data-kiosk-feed-empty>No scans yet today.</p>
                    @endforelse
                </div>
            </aside>
        </main>
    </div>
</body>
</html>
