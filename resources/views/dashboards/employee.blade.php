@extends('layouts.workspace')

@section('title', 'Employee dashboard')
@section('breadcrumb', 'Overview')
@section('meta_description', 'PayTrust Employee Self-Service dashboard for QR attendance and latest payslips.')

@section('content')
<main class="content dashboard-theme dashboard-theme--employee" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">EMPLOYEE SELF-SERVICE · {{ strtoupper($today->format('l, F j, Y')) }}</p>
            <h1>Employee dashboard</h1>
            <p class="page-description editorial-deck">
                Welcome back, {{ $employee?->name ?? $user->name }}. Check your QR attendance and your latest &amp; current payslips.
            </p>
        </div>
        @if ($profileState === 'active')
            <span class="build-badge emp-badge-active"><span class="status-dot"></span>Active profile · {{ $employee->employee_no }}</span>
        @elseif ($profileState === 'pending')
            <span class="build-badge"><span class="status-dot"></span>Pending Finance activation</span>
        @else
            <span class="build-badge"><span class="status-dot"></span>Account not linked</span>
        @endif
    </div>

    @unless ($user->hasCompleteProfile())
        <section class="setup-notice" aria-labelledby="profile-incomplete-notice">
            <span class="notice-icon" aria-hidden="true">!</span>
            <div>
                <p class="editorial-section-label">PROFILE SETUP REQUIRED</p>
                <h2 id="profile-incomplete-notice">Complete your My Profile &amp; upload your ID photo</h2>
                <p class="editorial-editor-note">
                    Set up your contact details, birthdate, and ID photo so HR can verify your account and issue your Company ID &amp; QR card.
                    <a class="hr-inline-link" href="{{ route('employees.self-profile') }}">Go to My Profile →</a>
                </p>
            </div>
        </section>
    @endunless

    @if ($profileState === 'unlinked')
        <section class="setup-notice" aria-labelledby="employee-notice-title">
            <span class="notice-icon" aria-hidden="true">i</span>
            <div>
                <p class="editorial-section-label">ACCOUNT LINKING REQUIRED</p>
                <h2 id="employee-notice-title">Your account is not linked to an employee profile yet</h2>
                <p class="editorial-editor-note">Ask HR to link your Employee account ({{ $user->email }}) to your employee record so your attendance and payslips appear here.</p>
            </div>
        </section>
    @elseif ($profileState === 'pending')
        <section class="setup-notice" aria-labelledby="employee-notice-title">
            <span class="notice-icon" aria-hidden="true">i</span>
            <div>
                <p class="editorial-section-label">ACTIVATION IN PROGRESS</p>
                <h2 id="employee-notice-title">Your employee profile is awaiting Finance activation</h2>
                <p class="editorial-editor-note">HR has linked your profile, and Finance must activate it before your employment details, attendance, and payslips become visible.</p>
            </div>
        </section>
    @else
        <section class="emp-identity-strip" aria-label="Employee summary">
            <div class="emp-identity-meta">
                <div class="emp-identity-item">
                    <span class="emp-identity-label">Department</span>
                    <strong>{{ $employee->department->name }}</strong>
                </div>
                <div class="emp-identity-item">
                    <span class="emp-identity-label">Position</span>
                    <strong>{{ $employee->position->name }}</strong>
                </div>
                <div class="emp-identity-item">
                    <span class="emp-identity-label">Employment type</span>
                    <strong>{{ ucfirst(str_replace('_', ' ', $employee->employment_type)) }}</strong>
                </div>
            </div>
            <a class="emp-profile-link" href="{{ route('employees.self-profile') }}">My Profile &amp; ID →</a>
        </section>
    @endif

    <p class="editorial-section-label">SELF-SERVICE SUMMARY</p>
    <section class="metric-grid" aria-label="Employee dashboard summary">
        <article class="metric-card">
            <div class="metric-top">
                <span>Profile &amp; ID status</span>
                <span class="metric-icon icon-brand" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/></svg>
                </span>
            </div>
            <p class="metric-value metric-value-text">
                {{ $user->hasCompleteProfile() ? 'Verified' : 'Setup required' }}
            </p>
            <p class="metric-caption">
                {{ $profileState === 'active' ? $employee->employee_no . ' · ' . $employee->department->name : 'Update details & photo in My Profile' }}
            </p>
        </article>

        <article class="metric-card">
            <div class="metric-top">
                <span>Attendance today</span>
                <span class="metric-icon icon-blue" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/></svg>
                </span>
            </div>
            <p class="metric-value metric-value-text">{{ $attendanceTodayLabel }}</p>
            <p class="metric-caption">
                {{ $profileState === 'active' ? $monthAttendanceCount . ' QR session(s) this month' : 'Available after profile activation' }}
            </p>
        </article>

        <article class="metric-card">
            <div class="metric-top">
                <span>Latest &amp; current payslips</span>
                <span class="metric-icon icon-green" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="14" rx="2"/><path d="M3.5 9h17M7.5 14h4"/></svg>
                </span>
            </div>
            <p class="metric-value {{ $profileState !== 'active' ? 'metric-value-text' : '' }}">
                {{ $profileState === 'active' ? $issuedPayslipsCount : '—' }}
            </p>
            <p class="metric-caption">
                {{ $profileState === 'active' ? 'Issued from approved payroll runs' : 'No payslips available yet' }}
            </p>
        </article>

        <article class="metric-card">
            <div class="metric-top">
                <span>Leave credits</span>
                <span class="metric-icon icon-amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-11A1.5 1.5 0 0 1 5 19V5a1.5 1.5 0 0 1 1.5-1.5Z"/><path d="M8.5 12h7M8.5 16h5"/></svg>
                </span>
            </div>
            <p class="metric-value {{ $profileState !== 'active' ? 'metric-value-text' : '' }}">
                {{ $profileState === 'active' ? number_format($totalLeaveCredits, 1) . 'd' : '—' }}
            </p>
            <p class="metric-caption">
                {{ $profileState === 'active' ? $pendingRequestsCount . ' pending request(s)' : 'Available after activation' }}
            </p>
        </article>
    </section>

    <div class="dashboard-grid emp-dashboard-grid">
        <section class="panel" aria-labelledby="attendance-panel-title">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">QR ATTENDANCE</p>
                    <h2 id="attendance-panel-title">Today's &amp; recent scans</h2>
                    <p>Recorded at the QR kiosk in Asia/Manila time</p>
                </div>
                <span class="quiet-label">{{ $monthAttendanceCount }} this month</span>
            </div>

            @if ($profileState === 'active' && ($todaySession !== null || $recentAttendance->isNotEmpty()))
                @if ($todaySession !== null)
                    <div class="emp-today-session">
                        <div>
                            <span class="emp-session-label">Time in</span>
                            <strong>{{ $todaySession->time_in ? \Illuminate\Support\Carbon::parse($todaySession->time_in, 'UTC')->timezone('Asia/Manila')->format('g:i A') : '—' }}</strong>
                        </div>
                        <div>
                            <span class="emp-session-label">Time out</span>
                            <strong>{{ $todaySession->time_out ? \Illuminate\Support\Carbon::parse($todaySession->time_out, 'UTC')->timezone('Asia/Manila')->format('g:i A') : 'Open session' }}</strong>
                        </div>
                        <span class="emp-pill emp-pill--{{ strtolower($todaySession->status) }}">{{ $todaySession->status }}</span>
                    </div>
                @endif

                <div class="emp-list" role="list">
                    @foreach ($recentAttendance as $session)
                        <div class="emp-list-row" role="listitem">
                            <div>
                                <strong>{{ \Illuminate\Support\Carbon::parse($session->work_date)->format('D, M j, Y') }}</strong>
                                <small>
                                    In: {{ $session->time_in ? \Illuminate\Support\Carbon::parse($session->time_in, 'UTC')->timezone('Asia/Manila')->format('g:i A') : '—' }}
                                    ·
                                    Out: {{ $session->time_out ? \Illuminate\Support\Carbon::parse($session->time_out, 'UTC')->timezone('Asia/Manila')->format('g:i A') : '—' }}
                                </small>
                            </div>
                            <span class="emp-pill emp-pill--{{ strtolower($session->status) }}">{{ $session->status }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state emp-empty-compact">
                    <span class="empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <h3>No attendance scans yet</h3>
                    <p>Scan your HR-issued QR ID card at the kiosk to record your Time-In and Time-Out.</p>
                </div>
            @endif
        </section>

        <div class="emp-column">
            <section class="panel" aria-labelledby="payslips-panel-title">
                <div class="panel-heading">
                    <div>
                        <p class="editorial-section-label">COMPENSATION</p>
                        <h2 id="payslips-panel-title">Latest &amp; current payslips</h2>
                        <p>Your latest and previous issued payslips</p>
                    </div>
                    <span class="quiet-label">{{ $issuedPayslipsCount }} issued</span>
                </div>

                @if ($profileState === 'active' && $recentPayslips->isNotEmpty())
                    <div class="emp-list" role="list">
                        @foreach ($recentPayslips as $payslip)
                            <div class="emp-list-row" role="listitem">
                                <div>
                                    <strong>
                                        {{ $loop->first ? 'Current / Latest · ' : '' }}
                                        {{ \Illuminate\Support\Carbon::parse($payslip->date_from)->format('M j') }}
                                        –
                                        {{ \Illuminate\Support\Carbon::parse($payslip->date_to)->format('M j, Y') }}
                                    </strong>
                                    <small>
                                        {{ ucfirst($payslip->run_type) }} run
                                        @if ($payslip->pay_date)
                                            · Pay date {{ \Illuminate\Support\Carbon::parse($payslip->pay_date)->format('M j, Y') }}
                                        @endif
                                    </small>
                                </div>
                                <span class="emp-pill emp-pill--closed">Issued</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state emp-empty-compact">
                        <span class="empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="14" rx="2"/><path d="M3.5 9h17M7.5 14h4"/></svg>
                        </span>
                        <h3>No issued payslips yet</h3>
                        <p>Your current and latest payslips will appear here once Payroll &amp; Finance release a run.</p>
                    </div>
                @endif
            </section>

            <section class="panel" aria-labelledby="quick-actions-title">
                <div class="panel-heading">
                    <div>
                        <p class="editorial-section-label">ACCOUNT TOOLS</p>
                        <h2 id="quick-actions-title">Quick actions</h2>
                        <p>Manage your profile, ID photo, and sign-in security</p>
                    </div>
                </div>

                <div class="emp-action-list">
                    <a class="emp-action-item" href="{{ route('employees.self-profile') }}">
                        <div>
                            <strong>My Profile &amp; Company ID request</strong>
                            <small>{{ $user->hasCompleteProfile() ? 'Profile verified · Request or check Company ID' : 'Upload ID photo & complete your profile' }}</small>
                        </div>
                        <span aria-hidden="true">→</span>
                    </a>
                    <a class="emp-action-item" href="{{ route('password.change.edit') }}">
                        <div>
                            <strong>Change account password</strong>
                            <small>Update your workspace sign-in password</small>
                        </div>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </section>
        </div>
    </div>

    <footer class="content-footer">
        <span>PayTrust · Philippines</span>
        <span>Employee self-service · Live workspace data</span>
    </footer>
</main>
@endsection

@push('dialogs')
<dialog class="developer-dialog" id="developer-dialog" aria-labelledby="developer-dialog-title">
    <form method="dialog" class="dialog-close-form"><button class="icon-button" aria-label="Close dialog">×</button></form>
    <img class="dialog-logo-icon" src="{{ asset('images/paytrust-app-icon.svg') }}" alt="">
    <p class="eyebrow">PROJECT INFORMATION</p>
    <h2 id="developer-dialog-title">PayTrust</h2>
    <p>Employee self-service shows only your QR attendance logs and issued payslips. Sensitive identifiers and payroll amounts are protected.</p>
    <div class="dialog-meta"><span>Build status</span><strong><span class="status-dot"></span> Employee self-service active</strong></div>
    <form method="dialog"><button class="primary-button">Done</button></form>
</dialog>
@endpush
