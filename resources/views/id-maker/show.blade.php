@extends('layouts.workspace')

@section('title', 'ID Card Preview')
@section('breadcrumb', 'ID Maker')

@vite(['resources/js/kiosk.js'])

@section('content')
@php
    $displayName = $employee?->name ?? $targetUser->name;
    $displayNo = $employee?->employee_no ?? 'STAFF';
    $displayDept = $employee?->department?->name ?? strtoupper(str_replace('_', ' ', (string) $targetUser->getRoleNames()->first()));
    $displayPos = $employee?->position?->name ?? 'WORKSPACE STAFF';
@endphp

<main class="content dashboard-theme dashboard-theme--hr_officer" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">COMPANY ID MAKER</p>
            <h1>ID card for {{ $displayName }}</h1>
            <p class="page-description editorial-deck">Preview the front and back Company ID card with uploaded photo and scannable QR code.</p>
        </div>
        <a class="hr-btn-secondary" href="{{ route('id-maker.index') }}">← Back to ID Maker</a>
    </div>

    @if (session('status'))
        <div class="setup-notice" role="status">
            <span class="notice-icon" aria-hidden="true">✓</span>
            <div>
                <h2>ID Card Ready</h2>
                <p>{{ session('status') }}</p>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="employee-alert employee-alert-error" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel" style="margin-bottom: 18px;">
        <div class="employee-toolbar">
            <div>
                <p class="editorial-section-label">ID STATUS</p>
                <h2>{{ $targetUser->hasIdPhoto() ? 'Ready to generate' : 'Missing ID photo' }}</h2>
                <p class="employee-count">
                    {{ $targetUser->hasIdPhoto() ? 'Generating a new ID issues a fresh QR token for kiosk scanning.' : 'Ask this user to upload their ID photo in My Profile first.' }}
                </p>
            </div>
            <div class="hr-strip-actions">
                @if ($issuedPlainToken)
                    <button class="hr-btn-secondary" type="button" onclick="window.print()">Print ID card</button>
                @endif
                <form method="POST" action="{{ route('id-maker.issue', $targetUser) }}">
                    @csrf
                    <button class="hr-btn-primary" type="submit" @disabled(! $targetUser->hasIdPhoto())>
                        {{ $activeToken ? 'Regenerate & Issue ID Card' : 'Generate & Issue ID Card' }}
                    </button>
                </form>
            </div>
        </div>
    </section>

    <div class="id-card-spread">
        <article class="id-card-face id-card-front" aria-label="Company ID Front">
            <div class="id-card-header">
                <img src="{{ asset('images/paytrust-app-icon.svg') }}" alt="">
                <div>
                    <strong>PayTrust</strong>
                    <span>OFFICIAL COMPANY ID</span>
                </div>
            </div>

            <div class="id-card-photo-wrap">
                @if ($targetUser->hasIdPhoto())
                    <img src="{{ route('profile.photo', $targetUser) }}" alt="ID photo of {{ $displayName }}">
                @else
                    <div class="id-card-photo-empty">No Photo</div>
                @endif
            </div>

            <div class="id-card-details">
                <h3>{{ $displayName }}</h3>
                <p class="id-card-pos">{{ $displayPos }}</p>
                <div class="id-card-meta-grid">
                    <div>
                        <span>ID NO.</span>
                        <strong>{{ $displayNo }}</strong>
                    </div>
                    <div>
                        <span>DEPARTMENT</span>
                        <strong>{{ $displayDept }}</strong>
                    </div>
                </div>
            </div>
        </article>

        <article class="id-card-face id-card-back" aria-label="Company ID Back">
            <div class="id-card-back-top">
                <span>ATTENDANCE QR</span>
                <strong>{{ $displayNo }}</strong>
            </div>

            <div class="id-card-qr-box">
                @if ($issuedPlainToken)
                    <canvas data-qr-token="{{ $issuedPlainToken }}" aria-label="Scannable QR code"></canvas>
                @else
                    <div class="id-card-qr-placeholder">
                        Click "Generate &amp; Issue ID Card" above to render a fresh scannable QR code.
                    </div>
                @endif
            </div>

            <p class="id-card-back-note">
                Scan this QR code at the PayTrust Kiosk to record Time-In and Time-Out. If lost, report to HR immediately for revocation.
            </p>
        </article>
    </div>
</main>
@endsection
