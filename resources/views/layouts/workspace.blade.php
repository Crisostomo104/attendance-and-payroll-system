<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F2E3D">
    <meta name="description" content="@yield('meta_description', 'PayTrust workforce workspace')">
    <title>@yield('title', 'Workspace') · PayTrust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/paytrust-app-icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/paytrust-app-icon-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/navigation.js'])
</head>
@php
    $authUser = auth()->user();
    $roleLabel = ucwords(str_replace('_', ' ', (string) $authUser->getRoleNames()->first() ?: 'Workspace user'));
    $initials = collect(preg_split('/\s+/', trim($authUser->name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $notifications = [];
    if (! $authUser->hasCompleteProfile()) {
        $notifications[] = [
            'title' => 'Complete your My Profile',
            'body' => 'Upload your ID photo and contact details for verification.',
            'url' => route('employees.self-profile'),
        ];
    }
    if ($authUser->hasRole('hr_officer')) {
        $pendingIds = \Illuminate\Support\Facades\DB::table('id_card_requests')
            ->where('company_id', $authUser->company_id)
            ->where('status', 'pending')
            ->count();
        if ($pendingIds > 0) {
            $notifications[] = [
                'title' => "{$pendingIds} pending Company ID request(s)",
                'body' => 'Open ID Maker to review and print ID cards.',
                'url' => route('id-maker.index'),
            ];
        }
    }
    $notifCount = count($notifications);
    $isDirectoryRoute = request()->routeIs('employees.index', 'employees.create', 'employees.edit', 'employees.qr.*');
@endphp
<body class="editorial-dashboard">
    <div class="app-layout">
        <aside class="sidebar" aria-label="Main navigation">
            <a class="brand" href="{{ route('dashboard') }}" aria-label="PayTrust workspace">
                <img class="brand-logo" src="{{ asset('images/paytrust-logo-horizontal-tagline.svg') }}" alt="">
            </a>

            <div class="sidebar-user-card">
                <strong>{{ mb_strtoupper($authUser->name) }}</strong>
                <span>{{ $roleLabel }}</span>
            </div>

            <nav class="primary-nav">
                <p class="nav-label">WORKSPACE</p>
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>
                    <span>Overview</span>
                </a>
                <a class="nav-link {{ request()->routeIs('employees.self-profile') ? 'is-active' : '' }}" href="{{ route('employees.self-profile') }}" @if (request()->routeIs('employees.self-profile')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21v-1.5a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4V21"/><circle cx="12" cy="7.5" r="4"/></svg>
                    <span>My profile</span>
                    @unless ($authUser->hasCompleteProfile())
                        <small class="nav-badge-warn">SETUP</small>
                    @endunless
                </a>

                @canany(['viewAny', 'create'], App\Models\Employee::class)
                    <p class="nav-label nav-label-spaced">PEOPLE OPERATIONS</p>
                    @can('viewAny', App\Models\Employee::class)
                        <a class="nav-link {{ $isDirectoryRoute ? 'is-active' : '' }}" href="{{ route('employees.index') }}" @if ($isDirectoryRoute) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="7.5" r="3.5"/><path d="M16 4.2a3.5 3.5 0 0 1 0 6.6M17 15h.5a3.5 3.5 0 0 1 3.5 3.5V20"/></svg>
                            <span>Employee directory</span>
                        </a>
                    @endcan
                    @can('create', App\Models\Employee::class)
                        <a class="nav-link {{ request()->routeIs('departments.*', 'positions.*') ? 'is-active' : '' }}" href="{{ route('departments.index') }}" @if (request()->routeIs('departments.*', 'positions.*')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h16M6 20V7l6-3 6 3v13M10 11h4M10 15h4"/></svg>
                            <span>Departments</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('attendance.*') ? 'is-active' : '' }}" href="{{ route('attendance.index') }}" @if (request()->routeIs('attendance.*')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/></svg>
                            <span>Attendance</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('id-maker.*') ? 'is-active' : '' }}" href="{{ route('id-maker.index') }}" @if (request()->routeIs('id-maker.*')) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6.5 16c.6-1.4 1.6-2 2.5-2s1.9.6 2.5 2M14 10h4M14 13h4"/></svg>
                            <span>ID Maker</span>
                        </a>
                        <a class="nav-link {{ request()->routeIs('kiosk.*') ? 'is-active' : '' }}" href="{{ route('kiosk.show') }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7V4h3M17 4h3v3M4 17v3h3M17 20h3v-3M8 8h3v3H8zM13 8h3v3h-3zM8 13h3v3H8zM13 13h3v3h-3z"/></svg>
                            <span>QR Kiosk</span>
                        </a>
                    @endcan
                @endcanany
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
                <div class="breadcrumb"><span>Workspace</span><span aria-hidden="true">/</span><strong>@yield('breadcrumb', 'Overview')</strong></div>
                <div class="topbar-actions">
                    <div class="topbar-clock-block">
                        <strong data-topbar-clock>{{ now('Asia/Manila')->format('H:i:s') }}</strong>
                        <span data-topbar-date>{{ now('Asia/Manila')->format('l, F j, Y') }}</span>
                    </div>

                    <details class="topbar-notify-dropdown">
                        <summary class="icon-button topbar-bell" aria-label="Notifications ({{ $notifCount }})">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg>
                            @if ($notifCount > 0)
                                <span class="topbar-bell-badge" aria-hidden="true">{{ $notifCount }}</span>
                            @endif
                        </summary>
                        <div class="topbar-notify-menu" role="region" aria-label="Notifications">
                            <div class="topbar-notify-header">
                                <strong>Notifications</strong>
                                <span>{{ $notifCount }} unread</span>
                            </div>
                            @forelse ($notifications as $item)
                                <a class="topbar-notify-item" href="{{ $item['url'] }}">
                                    <strong>{{ $item['title'] }}</strong>
                                    <span>{{ $item['body'] }}</span>
                                </a>
                            @empty
                                <p class="topbar-notify-empty">You are all caught up.</p>
                            @endforelse
                        </div>
                    </details>

                    <a class="topbar-avatar-link" href="{{ route('employees.self-profile') }}" title="My profile ({{ $authUser->name }})">
                        @if ($authUser->hasIdPhoto())
                            <img class="topbar-avatar-img" src="{{ route('profile.photo', $authUser) }}" alt="{{ $authUser->name }}">
                        @else
                            <span class="topbar-avatar-fallback">{{ $initials ?: 'PT' }}</span>
                        @endif
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">Sign out</button>
                    </form>
                    <details class="mobile-nav">
                        @include('partials.nav-menu-toggle', ['menuId' => 'workspace-mobile-navigation'])
                        <nav id="workspace-mobile-navigation" aria-label="Mobile navigation">
                            <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Overview</a>
                            <a class="nav-link {{ request()->routeIs('employees.self-profile') ? 'is-active' : '' }}" href="{{ route('employees.self-profile') }}" @if (request()->routeIs('employees.self-profile')) aria-current="page" @endif>
                                My profile @unless($authUser->hasCompleteProfile()) <small class="nav-badge-warn">SETUP</small> @endunless
                            </a>
                            @can('viewAny', App\Models\Employee::class)
                                <a class="nav-link {{ $isDirectoryRoute ? 'is-active' : '' }}" href="{{ route('employees.index') }}" @if ($isDirectoryRoute) aria-current="page" @endif>Employee directory</a>
                            @endcan
                            @can('create', App\Models\Employee::class)
                                <a class="nav-link {{ request()->routeIs('departments.*', 'positions.*') ? 'is-active' : '' }}" href="{{ route('departments.index') }}">Departments</a>
                                <a class="nav-link {{ request()->routeIs('attendance.*') ? 'is-active' : '' }}" href="{{ route('attendance.index') }}">Attendance</a>
                                <a class="nav-link {{ request()->routeIs('id-maker.*') ? 'is-active' : '' }}" href="{{ route('id-maker.index') }}">ID Maker</a>
                                <a class="nav-link {{ request()->routeIs('kiosk.*') ? 'is-active' : '' }}" href="{{ route('kiosk.show') }}">QR Kiosk</a>
                            @endcan
                        </nav>
                    </details>
                </div>
            </header>

            @yield('content')
        </div>
    </div>

    @stack('dialogs')

    <dialog
        class="developer-dialog session-timeout-dialog"
        id="session-timeout-dialog"
        aria-labelledby="session-timeout-title"
        data-session-timeout-dialog
        data-idle-ms="900000"
        data-warning-ms="10000"
        data-ping-url="{{ route('session.ping') }}"
    >
        <p class="eyebrow">SECURITY · INACTIVITY TIMEOUT</p>
        <h2 id="session-timeout-title">Still there?</h2>
        <p>You have been inactive for 15 minutes. Choose <strong>Keep Logged In</strong> to continue, or you will be signed out automatically in <strong data-session-countdown>10</strong>s.</p>
        <div class="session-countdown-track" role="progressbar" aria-valuemin="0" aria-valuemax="10" aria-valuenow="10" data-session-progress-wrap>
            <div class="session-countdown-fill" data-session-progress></div>
        </div>
        <div class="session-timeout-actions">
            <button type="button" class="hr-btn-secondary" data-session-logout>Logout</button>
            <button type="button" class="hr-btn-primary" data-session-keep>Keep Logged In</button>
        </div>
        <form id="session-auto-logout-form" method="POST" action="{{ route('logout') }}" hidden>
            @csrf
        </form>
    </dialog>
</body>
</html>
