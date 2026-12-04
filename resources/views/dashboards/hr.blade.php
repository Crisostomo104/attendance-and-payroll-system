@extends('layouts.workspace')

@section('title', 'HR Officer dashboard')
@section('breadcrumb', 'Overview')
@section('meta_description', 'PayTrust People Operations dashboard for managing employee records, onboarding, and workforce attendance.')

@section('content')
<main class="content dashboard-theme dashboard-theme--hr_officer" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">PEOPLE OPERATIONS · {{ strtoupper($today->format('l, F j, Y')) }}</p>
            <h1>HR Officer dashboard</h1>
            <p class="page-description editorial-deck">
                Manage employee records, account linking, and onboarding progress before Finance activation.
            </p>
        </div>
        <span class="build-badge"><span class="status-dot"></span>People operations · {{ $totalEmployeesCount }} record(s)</span>
    </div>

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
            <a class="hr-btn-secondary" href="{{ route('employees.index') }}">Open directory</a>
            <a class="hr-btn-primary" href="{{ route('employees.create') }}">+ New employee profile</a>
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
                <span>Pending requests</span>
                <span class="metric-icon icon-brand" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-11A1.5 1.5 0 0 1 5 19V5a1.5 1.5 0 0 1 1.5-1.5Z"/><path d="M8.5 12h7M8.5 16h5"/></svg>
                </span>
            </div>
            <p class="metric-value">{{ $pendingRequestsCount }}</p>
            <p class="metric-caption">{{ $openCorrectionsCount }} attendance correction(s) open</p>
        </article>
    </section>

    <div class="dashboard-grid emp-dashboard-grid">
        <div class="emp-column">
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
                        <p>Create your first employee profile to start onboarding and link an Employee account.</p>
                    </div>
                @endif
            </section>

            <section class="panel" aria-labelledby="departments-panel-title">
                <div class="panel-heading">
                    <div>
                        <p class="editorial-section-label">ORGANIZATION</p>
                        <h2 id="departments-panel-title">Department headcount</h2>
                        <p>Active and pending employee profiles by department</p>
                    </div>
                    <span class="quiet-label">{{ $departmentsCount }} department(s)</span>
                </div>

                @if ($departmentBreakdown->isNotEmpty())
                    <div class="emp-list" role="list">
                        @foreach ($departmentBreakdown as $dept)
                            <div class="emp-list-row" role="listitem">
                                <div>
                                    <strong>{{ $dept->name }}</strong>
                                    <small>{{ $dept->active_count }} active · {{ $dept->pending_count }} pending activation</small>
                                </div>
                                <span class="emp-pill">{{ $dept->active_count + $dept->pending_count }} total</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state emp-empty-compact">
                        <span class="empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 20h16M6 20V7l6-3 6 3v13M10 11h4M10 15h4"/></svg>
                        </span>
                        <h3>No departments configured yet</h3>
                        <p>Departments are created automatically as you add employee profiles.</p>
                    </div>
                @endif
            </section>
        </div>

        <div class="emp-column">
            <section class="panel" aria-labelledby="hr-requests-title">
                <div class="panel-heading">
                    <div>
                        <p class="editorial-section-label">REQUEST QUEUE</p>
                        <h2 id="hr-requests-title">Pending employee requests</h2>
                        <p>Leave, overtime, and correction filings awaiting action</p>
                    </div>
                    <span class="quiet-label">{{ $pendingRequestsCount }} pending</span>
                </div>

                @if ($pendingRequests->isNotEmpty())
                    <div class="emp-list" role="list">
                        @foreach ($pendingRequests as $item)
                            <div class="emp-list-row" role="listitem">
                                <div>
                                    <strong>{{ $item->employee_name }} · {{ ucwords(str_replace('_', ' ', $item->type)) }}</strong>
                                    <small>
                                        {{ $item->employee_no }}
                                        · {{ \Illuminate\Support\Carbon::parse($item->date_from)->format('M j, Y') }}
                                        @if ($item->date_to && $item->date_to !== $item->date_from)
                                            – {{ \Illuminate\Support\Carbon::parse($item->date_to)->format('M j, Y') }}
                                        @endif
                                        @if ($item->hours)
                                            · {{ number_format((float) $item->hours, 1) }} hrs
                                        @endif
                                    </small>
                                </div>
                                <span class="emp-pill emp-pill--pending">{{ ucfirst($item->status) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state emp-empty-compact">
                        <span class="empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-11A1.5 1.5 0 0 1 5 19V5a1.5 1.5 0 0 1 1.5-1.5Z"/><path d="M8.5 12h7M8.5 16h5"/></svg>
                        </span>
                        <h3>No pending requests</h3>
                        <p>Employee leave, overtime, and correction requests will appear here when submitted.</p>
                    </div>
                @endif
            </section>

            <section class="panel" aria-labelledby="hr-tools-title">
                <div class="panel-heading">
                    <div>
                        <p class="editorial-section-label">HR TOOLS &amp; AUDIT</p>
                        <h2 id="hr-tools-title">Quick actions &amp; recent changes</h2>
                        <p>Directory shortcuts and tamper-evident HR audit entries</p>
                    </div>
                </div>

                <div class="emp-action-list">
                    <a class="emp-action-item" href="{{ route('employees.create') }}">
                        <div>
                            <strong>Create employee profile</strong>
                            <small>Add a new employee record and link their user account</small>
                        </div>
                        <span aria-hidden="true">→</span>
                    </a>
                    <a class="emp-action-item" href="{{ route('employees.index') }}">
                        <div>
                            <strong>Browse employee directory</strong>
                            <small>Search, inspect, and update existing employee profiles</small>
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

                @if ($recentHrAudit->isNotEmpty())
                    <div class="emp-holidays-block">
                        <p class="editorial-section-label">RECENT HR AUDIT EVENTS</p>
                        <div class="emp-list" role="list">
                            @foreach ($recentHrAudit as $entry)
                                <div class="emp-list-row" role="listitem">
                                    <div>
                                        <strong>{{ ucwords(str_replace(['.', '_'], ' ', $entry->action)) }}</strong>
                                        <small>{{ \Illuminate\Support\Carbon::parse($entry->occurred_at)->timezone('Asia/Manila')->format('M j, Y · g:i A') }}</small>
                                    </div>
                                    <span class="emp-pill">{{ $entry->subject_type }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        </div>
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
    <p>HR Officers manage employee profiles, department assignments, and account linking. Separation of duties requires Finance to activate new employee profiles before they become active.</p>
    <div class="dialog-meta"><span>Build status</span><strong><span class="status-dot"></span> People operations active</strong></div>
    <form method="dialog"><button class="primary-button">Done</button></form>
</dialog>
@endpush
