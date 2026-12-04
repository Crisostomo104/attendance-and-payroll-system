@extends('layouts.workspace')

@section('title', 'HR Officer dashboard')
@section('breadcrumb', 'Overview')
@section('meta_description', 'PayTrust People Operations dashboard for employee records, attendance monitoring, and Company ID issuance.')

@section('content')
<main class="content dashboard-theme dashboard-theme--hr_officer" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">PEOPLE OPERATIONS · {{ strtoupper($today->format('l, F j, Y')) }}</p>
            <h1>HR Officer dashboard</h1>
            <p class="page-description editorial-deck">
                Create employee accounts, monitor QR time-in/time-out, fix missing time-outs, and issue Company IDs.
            </p>
        </div>
        <span class="build-badge"><span class="status-dot"></span>People operations · {{ $totalEmployeesCount }} record(s)</span>
    </div>

    @unless ($user->hasCompleteProfile())
        <section class="setup-notice" aria-labelledby="hr-profile-incomplete">
            <span class="notice-icon" aria-hidden="true">!</span>
            <div>
                <p class="editorial-section-label">PROFILE SETUP REQUIRED</p>
                <h2 id="hr-profile-incomplete">Complete your My Profile &amp; upload your ID photo</h2>
                <p class="editorial-editor-note">
                    Verify your account details and upload an ID photo in My Profile.
                    <a class="hr-inline-link" href="{{ route('employees.self-profile') }}">Go to My Profile →</a>
                </p>
            </div>
        </section>
    @endunless

    <section class="hr-action-strip" aria-label="People operations summary">
        <div class="emp-identity-meta">
            <div class="emp-identity-item">
                <span class="emp-identity-label">Active workforce</span>
                <strong>{{ $activeEmployeesCount }} employee(s)</strong>
            </div>
            <div class="emp-identity-item">
                <span class="emp-identity-label">Pending Finance activation</span>
                <strong>{{ $pendingEmployeesCount }} profile(s)</strong>
            </div>
            <div class="emp-identity-item">
                <span class="emp-identity-label">Unlinked employee accounts</span>
                <strong>{{ $unlinkedEmployeeUsersCount }} account(s)</strong>
            </div>
        </div>
        <div class="hr-strip-actions">
            <a class="hr-btn-secondary" href="{{ route('id-maker.index') }}">ID Maker ({{ $pendingIdRequestsCount }})</a>
            <a class="hr-btn-secondary" href="{{ route('attendance.index') }}">Attendance</a>
            <a class="hr-btn-primary" href="{{ route('employees.create') }}">+ New employee</a>
        </div>
    </section>

    <p class="editorial-section-label">WORKFORCE SNAPSHOT</p>
    <section class="metric-grid" aria-label="HR Officer dashboard summary">
        <article class="metric-card">
            <div class="metric-top">
                <span>Active employees</span>
                <span class="metric-icon icon-green" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/><path d="m17 11 2 2 4-4"/></svg>
                </span>
            </div>
            <p class="metric-value">{{ $activeEmployeesCount }}</p>
            <p class="metric-caption">Across {{ $departmentsCount }} department(s)</p>
        </article>

        <article class="metric-card">
            <div class="metric-top">
                <span>Awaiting activation</span>
                <span class="metric-icon icon-amber" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5v4.5l3 2"/></svg>
                </span>
            </div>
            <p class="metric-value">{{ $pendingEmployeesCount }}</p>
            <p class="metric-caption">Profiles awaiting Finance review</p>
        </article>

        <article class="metric-card">
            <div class="metric-top">
                <span>Present today</span>
                <span class="metric-icon icon-blue" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M8 3.5v3M16 3.5v3M4 8.5h16M5.5 5.5h13a1.5 1.5 0 0 1 1.5 1.5v11.5a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5V7a1.5 1.5 0 0 1 1.5-1.5Z"/></svg>
                </span>
            </div>
            <p class="metric-value">{{ $presentTodayCount }}</p>
            <p class="metric-caption">{{ $unlinkedEmployeeUsersCount }} unlinked employee account(s)</p>
        </article>

        <article class="metric-card">
            <div class="metric-top">
                <span>Pending ID requests</span>
                <span class="metric-icon icon-brand" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6.5 16c.6-1.4 1.6-2 2.5-2s1.9.6 2.5 2M14 10h4M14 13h4"/></svg>
                </span>
            </div>
            <p class="metric-value">{{ $pendingIdRequestsCount }}</p>
            <p class="metric-caption">Ready for ID Maker &amp; QR issuance</p>
        </article>
    </section>

    <div class="dashboard-grid emp-dashboard-grid">
        <section class="panel" aria-labelledby="recent-employees-title">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">EMPLOYEE DIRECTORY</p>
                    <h2 id="recent-employees-title">Recent employee profiles</h2>
                    <p>Latest records created or updated in your company</p>
                </div>
                <a class="quiet-label hr-inline-link" href="{{ route('employees.index') }}">View all →</a>
            </div>

            @if ($recentEmployees->isNotEmpty())
                <div class="emp-list" role="list">
                    @foreach ($recentEmployees as $emp)
                        <div class="emp-list-row" role="listitem">
                            <div>
                                <strong>{{ $emp->name }} <span class="hr-emp-no">· {{ $emp->employee_no }}</span></strong>
                                <small>
                                    {{ $emp->department?->name ?? 'No department' }}
                                    · {{ $emp->position?->name ?? 'No position' }}
                                    · {{ $emp->user_id ? 'Account linked' : 'Unlinked' }}
                                </small>
                            </div>
                            <div class="hr-row-meta">
                                <span class="emp-pill emp-pill--{{ $emp->status->value === 'active' ? 'approved' : 'pending' }}">
                                    {{ $emp->status->label() }}
                                </span>
                                <a class="hr-edit-link" href="{{ route('employees.edit', $emp) }}">Edit</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state emp-empty-compact">
                    <span class="empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/></svg>
                    </span>
                    <h3>No employee profiles yet</h3>
                    <p>Create your first employee profile to start onboarding and issue Company IDs.</p>
                </div>
            @endif
        </section>

        <section class="panel" aria-labelledby="hr-tools-title">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">HR TOOLS</p>
                    <h2 id="hr-tools-title">Quick actions</h2>
                    <p>Core HR workflows</p>
                </div>
            </div>

            <div class="emp-action-list">
                <a class="emp-action-item" href="{{ route('employees.create') }}">
                    <div>
                        <strong>Create employee account</strong>
                        <small>Auto-numbered profile with default login password123</small>
                    </div>
                    <span aria-hidden="true">→</span>
                </a>
                <a class="emp-action-item" href="{{ route('departments.index') }}">
                    <div>
                        <strong>Departments &amp; positions</strong>
                        <small>Manage standardized uppercase departments and positions</small>
                    </div>
                    <span aria-hidden="true">→</span>
                </a>
                <a class="emp-action-item" href="{{ route('attendance.index') }}">
                    <div>
                        <strong>Attendance monitor</strong>
                        <small>View QR scans and fill missing time-outs only</small>
                    </div>
                    <span aria-hidden="true">→</span>
                </a>
                <a class="emp-action-item" href="{{ route('id-maker.index') }}">
                    <div>
                        <strong>Company ID Maker</strong>
                        <small>Review ID requests and print front/back QR ID cards</small>
                    </div>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </section>
    </div>

    <footer class="content-footer">
        <span>PayTrust · Philippines</span>
        <span>People operations · Finance separately activates new profiles</span>
    </footer>
</main>
@endsection

@push('dialogs')
<dialog class="developer-dialog" id="developer-dialog" aria-labelledby="developer-dialog-title">
    <form method="dialog" class="dialog-close-form"><button class="icon-button" aria-label="Close dialog">×</button></form>
    <img class="dialog-logo-icon" src="{{ asset('images/paytrust-app-icon.svg') }}" alt="">
    <p class="eyebrow">PROJECT INFORMATION</p>
    <h2 id="developer-dialog-title">PayTrust</h2>
    <p>HR Officers manage employee profiles, departments, QR attendance monitoring, missing time-outs, and Company ID issuance.</p>
    <div class="dialog-meta"><span>Build status</span><strong><span class="status-dot"></span> People operations active</strong></div>
    <form method="dialog"><button class="primary-button">Done</button></form>
</dialog>
@endpush
