<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2E3D">
    <meta name="description" content="Development-stage Philippine HRMS dashboard. No live payroll data is connected.">
    <title>Workforce overview · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/paytrust-app-icon-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/navigation.js'])
</head>
<body class="editorial-dashboard">
    <div class="app-layout">
        <aside class="sidebar" aria-label="Main navigation">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="PayTrust workspace">
                <img class="brand-logo" src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="">
            </a>

            <nav class="primary-nav">
                <p class="nav-label">WORKSPACE</p>
                <a class="nav-link is-active" href="{{ route('dashboard') }}" aria-current="page">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
                    <span>Overview</span>
                </a>

                <p class="nav-label nav-label-spaced">PEOPLE OPERATIONS</p>
                <span class="nav-link is-disabled" aria-disabled="true" title="Employee directory is not available yet">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/><path d="M16 4.2a3.5 3.5 0 0 1 0 6.6M17 15h.5a3.5 3.5 0 0 1 3.5 3.5V20"/></svg>
                    <span>Employee directory</span><small>SOON</small>
                </span>
                <span class="nav-link is-disabled" aria-disabled="true" title="Attendance is not available yet">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/></svg>
                    <span>Attendance</span><small>SOON</small>
                </span>
                <span class="nav-link is-disabled" aria-disabled="true" title="Requests are not available yet">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-11A1.5 1.5 0 0 1 5 19V5a1.5 1.5 0 0 1 1.5-1.5Z"/><path d="M14 3.5V8h4M8.5 12h7M8.5 16h7"/></svg>
                    <span>Requests</span><small>SOON</small>
                </span>

                <p class="nav-label nav-label-spaced">FINANCE</p>
                <span class="nav-link is-disabled" aria-disabled="true" title="Payroll is not available yet">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2"/><path d="M3.5 9h17M7.5 14h3"/></svg>
                    <span>Payroll</span><small>SOON</small>
                </span>
                <span class="nav-link is-disabled" aria-disabled="true" title="Reports are not available yet">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5h16M6.5 16V10m5.5 6V5m5.5 11v-4"/></svg>
                    <span>Reports</span><small>SOON</small>
                </span>
            </nav>

            <div class="sidebar-bottom">
                <div class="sidebar-status"><span class="status-dot"></span><span>Build in progress</span></div>
                <button class="text-button" type="button" data-open-developer-dialog>About this build <span aria-hidden="true">↗</span></button>
                <p class="powered-by">Powered by: <strong>Loadsss</strong></p>
            </div>
        </aside>

        <div class="workspace">
            <header class="topbar">
                <a class="mobile-brand" href="{{ route('dashboard') }}" aria-label="PayTrust workspace"><img class="mobile-brand-icon" src="{{ asset('images/paytrust-app-icon.svg') }}" alt=""><strong>PayTrust</strong></a>
                <div class="breadcrumb"><span>Workspace</span><span aria-hidden="true">/</span><strong>Overview</strong></div>
                <div class="topbar-actions">
                    <span class="today-label">{{ now('Asia/Manila')->format('D, M j, Y') }}</span>
                    <span class="topbar-user">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">Sign out</button>
                    </form>
                    <button class="icon-button" type="button" aria-label="Notifications are not available yet" disabled>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg>
                    </button>
                    <details class="mobile-nav">
                        @include('partials.nav-menu-toggle', ['menuId' => 'workspace-mobile-navigation'])
                        <nav id="workspace-mobile-navigation" aria-label="Mobile navigation">
                            <a class="nav-link is-active" href="{{ route('dashboard') }}" aria-current="page">Overview</a>
                            <span class="nav-link is-disabled" aria-disabled="true">Employee directory <small>SOON</small></span>
                            <span class="nav-link is-disabled" aria-disabled="true">Attendance <small>SOON</small></span>
                            <span class="nav-link is-disabled" aria-disabled="true">Requests <small>SOON</small></span>
                            <span class="nav-link is-disabled" aria-disabled="true">Payroll <small>SOON</small></span>
                            <span class="nav-link is-disabled" aria-disabled="true">Reports <small>SOON</small></span>
                        </nav>
                    </details>
                </div>
            </header>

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
                        <p class="editorial-editor-note">No HRMS records are connected yet. This overview intentionally shows no sample employee or payroll data.</p>
                    </div>
                </section>

                <p class="editorial-section-label">WORKFORCE SUMMARY</p>
                <section class="metric-grid" aria-label="Workforce summary">
                    <article class="metric-card">
                        <div class="metric-top"><span>Active employees</span><span class="metric-icon icon-brand" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/><path d="M16 4.2a3.5 3.5 0 0 1 0 6.6"/></svg>
                        </span></div>
                        <p class="metric-value" aria-label="Not available">—</p>
                        <p class="metric-caption">Available after employee setup</p>
                    </article>
                    <article class="metric-card">
                        <div class="metric-top"><span>Present today</span><span class="metric-icon icon-green" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="m8.5 12.2 2.3 2.3 4.7-5"/></svg>
                        </span></div>
                        <p class="metric-value" aria-label="Not available">—</p>
                        <p class="metric-caption">Available after attendance setup</p>
                    </article>
                    <article class="metric-card">
                        <div class="metric-top"><span>Pending approvals</span><span class="metric-icon icon-amber" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M7 3.5h7l4 4V20a.5.5 0 0 1-.5.5h-11A1.5 1.5 0 0 1 5 19V5a1.5 1.5 0 0 1 1.5-1.5Z"/><path d="M14 3.5V8h4M8.5 12h7M8.5 16h4"/></svg>
                        </span></div>
                        <p class="metric-value" aria-label="Not available">—</p>
                        <p class="metric-caption">Available after requests setup</p>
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
                            <h3>No activity yet</h3>
                            <p>Once people and workflows are configured, important updates will appear here.</p>
                        </div>
                    </section>

                    <section class="panel checklist-panel" aria-labelledby="checklist-title">
                        <div class="panel-heading">
                            <div><p class="editorial-section-label">IMPLEMENTATION CHECKLIST</p><h2 id="checklist-title">Getting started</h2><p>Key steps before going live</p></div>
                            <span class="step-count">0 <span>of 4</span></span>
                        </div>
                        <ol class="checklist">
                            <li><span class="check-number">1</span><span><strong>Set up your organization</strong><small>Company details and departments</small></span><span class="check-state">Upcoming</span></li>
                            <li><span class="check-number">2</span><span><strong>Add your employees</strong><small>Secure employee records</small></span><span class="check-state">Upcoming</span></li>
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
        </div>
    </div>

    <dialog class="developer-dialog" id="developer-dialog" aria-labelledby="developer-dialog-title">
        <form method="dialog" class="dialog-close-form"><button class="icon-button" aria-label="Close dialog">×</button></form>
        <img class="dialog-logo-icon" src="{{ asset('images/paytrust-app-icon.svg') }}" alt="">
        <p class="eyebrow">PROJECT INFORMATION</p>
        <h2 id="developer-dialog-title">PayTrust</h2>
        <p>This workspace is under development. Employee, attendance, approval, and payroll features are not connected yet. Payroll calculations will remain unavailable until verified statutory tables and approval controls are implemented.</p>
        <div class="dialog-meta"><span>Build status</span><strong><span class="status-dot"></span> Foundation in progress</strong></div>
        <form method="dialog"><button class="primary-button">Done</button></form>
    </dialog>
</body>
</html>
