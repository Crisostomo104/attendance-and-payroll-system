@extends('layouts.workspace')

@section('title', 'Workforce overview')
@section('breadcrumb', 'Overview')
@section('meta_description', 'Development-stage Philippine HRMS dashboard. No live payroll data is connected.')

@section('content')
<main class="content" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">{{ strtoupper(now('Asia/Manila')->format('l, F j, Y')) }}</p>
            <h1>Workforce overview</h1>
            <p class="page-description editorial-deck">A clear view of your people operations, attendance, and payroll.</p>
        </div>
        <span class="build-badge"><span class="status-dot"></span>Setup in progress</span>
    </div>

    <section class="setup-notice" aria-labelledby="setup-notice-title">
        <span class="notice-icon" aria-hidden="true">i</span>
        <div>
            <p class="editorial-section-label">WORKSPACE NOTICE</p>
            <h2 id="setup-notice-title">Your workspace is being set up</h2>
            <p class="editorial-editor-note">Employee profiles and Finance activation are now available. Attendance, requests, and payroll remain in development; this overview shows only data available to your role.</p>
        </div>
    </section>

    <p class="editorial-section-label">WORKFORCE SUMMARY</p>
    <section class="metric-grid" aria-label="Workforce summary">
        <article class="metric-card">
            <div class="metric-top"><span>Active employees</span><span class="metric-icon icon-brand" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/><path d="M16 4.2a3.5 3.5 0 0 1 0 6.6"/></svg>
            </span></div>
            <p class="metric-value" aria-label="{{ $activeEmployeesCount === null ? 'Not available' : $activeEmployeesCount }}">{{ $activeEmployeesCount ?? '—' }}</p>
            <p class="metric-caption">{{ $activeEmployeesCount === null ? 'Not available to this role' : 'Active employee profiles' }}</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Present today</span><span class="metric-icon icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="m8.5 12.2 2.3 2.3 4.7-5"/></svg>
            </span></div>
            <p class="metric-value" aria-label="Not available">—</p>
            <p class="metric-caption">Available after attendance setup</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Pending employee activations</span><span class="metric-icon icon-amber" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-11A1.5 1.5 0 0 1 5 19V5a1.5 1.5 0 0 1 1.5-1.5Z"/><path d="M14 3.5V8h4M8.5 12h7M8.5 16h4"/></svg>
            </span></div>
            <p class="metric-value" aria-label="{{ $pendingEmployeeActivationsCount === null ? 'Not available' : $pendingEmployeeActivationsCount }}">{{ $pendingEmployeeActivationsCount ?? '—' }}</p>
            <p class="metric-caption">{{ $pendingEmployeeActivationsCount === null ? 'Not available to this role' : 'Employee profiles awaiting Finance activation' }}</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Payroll status</span><span class="metric-icon icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="14" rx="2"/><path d="M3.5 9h17M7.5 14h3"/></svg>
            </span></div>
            <p class="metric-value metric-value-text">Not configured</p>
            <p class="metric-caption">No payroll amounts are shown</p>
        </article>
    </section>

    <div class="dashboard-grid">
        <section class="panel activity-panel" aria-labelledby="activity-title">
            <div class="panel-heading">
                <div><p class="editorial-section-label">ACTIVITY REGISTER</p><h2 id="activity-title">Recent activity</h2><p>Updates from across your workspace</p></div>
                <span class="quiet-label">Activity feed</span>
            </div>
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 4.5h14A1.5 1.5 0 0 1 20.5 6v12a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 18V6A1.5 1.5 0 0 1 5 4.5Z"/><path d="M7.5 9h9M7.5 12.5h6M7.5 16h3"/></svg>
                </span>
                <h3>Activity feed is not available yet</h3>
                <p>Employee profile changes are recorded in the tamper-evident audit chain.</p>
            </div>
        </section>

        <section class="panel checklist-panel" aria-labelledby="checklist-title">
            <div class="panel-heading">
                <div><p class="editorial-section-label">IMPLEMENTATION CHECKLIST</p><h2 id="checklist-title">Getting started</h2><p>Key steps before going live</p></div>
                <span class="step-count">1 <span>of 4</span></span>
            </div>
            <ol class="checklist">
                <li><span class="check-number">1</span><span><strong>Set up your organization</strong><small>Company details and departments</small></span><span class="check-state">Upcoming</span></li>
                <li><span class="check-number">2</span><span><strong>Employee directory</strong><small>Profiles with separate Finance activation</small></span><span class="check-state">Available</span></li>
                <li><span class="check-number">3</span><span><strong>Configure attendance</strong><small>Work schedules and policies</small></span><span class="check-state">Upcoming</span></li>
                <li><span class="check-number">4</span><span><strong>Review payroll settings</strong><small>Approved statutory tables required</small></span><span class="check-state">Upcoming</span></li>
            </ol>
        </section>
    </div>

    <footer class="content-footer">
        <span>PayTrust · Philippines</span>
        <span>Development workspace · No live payroll data</span>
    </footer>
</main>
@endsection

@push('dialogs')
<dialog class="developer-dialog" id="developer-dialog" aria-labelledby="developer-dialog-title">
    <form method="dialog" class="dialog-close-form"><button class="icon-button" aria-label="Close dialog">×</button></form>
    <img class="dialog-logo-icon" src="{{ asset('images/paytrust-app-icon.svg') }}" alt="">
    <p class="eyebrow">PROJECT INFORMATION</p>
    <h2 id="developer-dialog-title">PayTrust</h2>
    <p>This workspace is under development. Employee, attendance, approval, and payroll features are not fully connected yet. Payroll calculations will remain unavailable until verified statutory tables and approval controls are implemented.</p>
    <div class="dialog-meta"><span>Build status</span><strong><span class="status-dot"></span> Foundation in progress</strong></div>
    <form method="dialog"><button class="primary-button">Done</button></form>
</dialog>
@endpush
