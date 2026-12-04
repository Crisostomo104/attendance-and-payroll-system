@extends('layouts.workspace')

@section('title', 'Employee QR card')
@section('breadcrumb', 'Employee QR')

@vite(['resources/js/kiosk.js'])

@section('content')
<main class="content dashboard-theme dashboard-theme--hr_officer" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">ATTENDANCE CREDENTIAL</p>
            <h1>Employee QR card</h1>
            <p class="page-description editorial-deck">Issue or rotate a random QR token for {{ $employee->name }} ({{ $employee->employee_no }}).</p>
        </div>
        <a class="hr-btn-secondary" href="{{ route('employees.index') }}">← Back to directory</a>
    </div>

    @if (session('status'))
        <div class="setup-notice" role="status">
            <span class="notice-icon" aria-hidden="true">✓</span>
            <div>
                <h2>QR code issued</h2>
                <p>{{ session('status') }}</p>
            </div>
        </div>
    @endif

    <div class="dashboard-grid emp-dashboard-grid">
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">EMPLOYEE DETAILS</p>
                    <h2>{{ $employee->name }}</h2>
                    <p>{{ $employee->employee_no }} · {{ $employee->department?->name }} · {{ $employee->position?->name }}</p>
                </div>
                <span class="emp-pill emp-pill--{{ $employee->status->value === 'active' ? 'approved' : 'pending' }}">{{ $employee->status->label() }}</span>
            </div>

            <div class="qr-meta-box">
                @if ($activeToken)
                    <p><strong>Active QR token:</strong> Issued {{ \Illuminate\Support\Carbon::parse($activeToken->issued_at, 'UTC')->timezone('Asia/Manila')->format('M j, Y · g:i A') }}</p>
                    <p class="employee-field-hint">Only the SHA-256 hash is stored in the database. Issuing a new QR code automatically revokes the previous one.</p>
                @else
                    <p><strong>No active QR code yet.</strong> Issue a QR code so this employee can scan in and out at the kiosk.</p>
                @endif
            </div>

            <form method="POST" action="{{ route('employees.qr.issue', $employee) }}" class="qr-issue-form">
                @csrf
                <button class="employee-primary-button" type="submit">
                    {{ $activeToken ? 'Rotate / issue new QR code' : 'Issue QR code' }}
                </button>
            </form>
        </section>

        <section class="panel qr-card-panel">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">PRINTABLE ID CARD</p>
                    <h2>Scannable QR code</h2>
                    <p>Print or save this QR card for the employee</p>
                </div>
            </div>

            @if ($issuedPlainToken)
                <div class="qr-print-card">
                    <canvas data-qr-token="{{ $issuedPlainToken }}" aria-label="Employee QR code"></canvas>
                    <strong>{{ $employee->name }}</strong>
                    <span>{{ $employee->employee_no }} · {{ $employee->department?->name }}</span>
                    <button class="hr-btn-secondary" type="button" onclick="window.print()">Print QR card</button>
                </div>
            @else
                <div class="empty-state emp-empty-compact">
                    <h3>{{ $activeToken ? 'Token hidden for security' : 'No QR issued yet' }}</h3>
                    <p>{{ $activeToken ? 'Click "Rotate / issue new QR code" to generate and display a fresh printable QR card.' : 'Click "Issue QR code" on the left to generate a scannable QR card.' }}</p>
                </div>
            @endif
        </section>
    </div>
</main>
@endsection
