@extends('layouts.workspace')

@section('title', 'Attendance monitor')
@section('breadcrumb', 'Attendance')

@section('content')
<main class="content dashboard-theme dashboard-theme--hr_officer" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">TIME &amp; ATTENDANCE</p>
            <h1>Attendance monitor</h1>
            <p class="page-description editorial-deck">Track employee time-in and time-out scans. Scanner timestamps are locked; HR may only fill in missing time-outs.</p>
        </div>
        <span class="build-badge"><span class="status-dot"></span>{{ $missingCount }} missing time-out(s)</span>
    </div>

    @if (session('status'))
        <div class="setup-notice" role="status">
            <span class="notice-icon" aria-hidden="true">✓</span>
            <div>
                <h2>Saved</h2>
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

    <section class="panel">
        <div class="employee-toolbar">
            <form class="att-filter-form" method="GET" action="{{ route('attendance.index') }}">
                <label class="sr-only" for="att-date">Work date</label>
                <input class="auth-input" id="att-date" name="date" type="date" value="{{ $date }}" @if($missingOnly) disabled @endif>
                <label class="att-checkbox-label">
                    <input type="checkbox" name="missing_only" value="1" @checked($missingOnly)>
                    <span>Missing time-out only ({{ $missingCount }})</span>
                </label>
                <button class="hr-btn-secondary" type="submit">Filter</button>
            </form>
            <a class="hr-btn-primary" href="{{ route('kiosk.show') }}" target="_blank" rel="noopener">Open QR scanner kiosk ↗</a>
        </div>

        @if ($sessions->isEmpty())
            <div class="empty-state emp-empty-compact">
                <h3>No attendance sessions found</h3>
                <p>{{ $missingOnly ? 'All recorded sessions already have a time-out.' : 'No QR scans recorded for this date yet.' }}</p>
            </div>
        @else
            <div class="employee-table-wrap">
                <table class="employee-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Date</th>
                            <th>Time in</th>
                            <th>Time out</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sessions as $session)
                            <tr>
                                <td>
                                    <strong>{{ $session->employee_name }}</strong>
                                    <div class="hr-emp-no">{{ $session->employee_no }} · {{ $session->department_name ?? '—' }}</div>
                                </td>
                                <td>{{ \Illuminate\Support\Carbon::parse($session->work_date)->format('M j, Y') }}</td>
                                <td>
                                    @if ($session->time_in)
                                        <strong>{{ \Illuminate\Support\Carbon::parse($session->time_in, 'UTC')->timezone('Asia/Manila')->format('g:i A') }}</strong>
                                        <div class="hr-emp-no">Scanner (locked)</div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($session->time_out)
                                        <strong>{{ \Illuminate\Support\Carbon::parse($session->time_out, 'UTC')->timezone('Asia/Manila')->format('g:i A') }}</strong>
                                        <div class="hr-emp-no">{{ $session->time_out_source === 'hr_missing_timeout' ? 'HR filled' : 'Scanner (locked)' }}</div>
                                    @else
                                        <span class="emp-pill emp-pill--pending">Missing time-out</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="emp-pill emp-pill--{{ strtolower($session->status) }}">{{ $session->status }}</span>
                                </td>
                                <td>
                                    @if ($session->time_out_log_id === null)
                                        <form class="att-timeout-form" method="POST" action="{{ route('attendance.missing-timeout', $session->public_id) }}">
                                            @csrf
                                            <input class="auth-input att-time-input" name="time_out" type="time" required aria-label="Time out for {{ $session->employee_name }}">
                                            <input class="auth-input att-reason-input" name="reason" type="text" placeholder="Reason (e.g. Forgot to scan out)" required maxlength="500">
                                            <button class="hr-btn-primary" type="submit">Save time-out</button>
                                        </form>
                                    @else
                                        <span class="hr-emp-no">Locked</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>
@endsection
