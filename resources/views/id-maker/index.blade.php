@extends('layouts.workspace')

@section('title', 'ID Maker')
@section('breadcrumb', 'ID Maker')

@section('content')
<main class="content dashboard-theme dashboard-theme--hr_officer" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">PEOPLE OPERATIONS</p>
            <h1>Company ID Maker</h1>
            <p class="page-description editorial-deck">Generate printable front-and-back Company IDs with scannable QR codes. Users must upload an ID photo in My Profile first.</p>
        </div>
        <span class="build-badge"><span class="status-dot"></span>{{ $pendingRequests->count() }} pending request(s)</span>
    </div>

    <div class="dashboard-grid emp-dashboard-grid">
        <section class="panel" aria-labelledby="id-requests-queue-title">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">ID REQUEST QUEUE</p>
                    <h2 id="id-requests-queue-title">Pending ID requests</h2>
                    <p>Users who requested a new or replacement Company ID</p>
                </div>
                <span class="quiet-label">{{ $pendingRequests->count() }} pending</span>
            </div>

            @if ($pendingRequests->isNotEmpty())
                <div class="emp-list" role="list">
                    @foreach ($pendingRequests as $req)
                        <div class="emp-list-row" role="listitem">
                            <div>
                                <strong>{{ $req->name }} @if($req->employee_no)<span class="hr-emp-no">· {{ $req->employee_no }}</span>@endif</strong>
                                <small>
                                    {{ ucfirst($req->request_type) }} ID
                                    @if($req->department_name) · {{ $req->department_name }} @endif
                                    @if($req->reason) · "{{ $req->reason }}" @endif
                                </small>
                            </div>
                            <div class="hr-row-meta">
                                @if ($req->id_photo_path)
                                    <a class="hr-btn-primary" href="{{ route('id-maker.show', $req->user_public_id) }}">Open ID Maker</a>
                                @else
                                    <span class="emp-pill emp-pill--pending">Photo required</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state emp-empty-compact">
                    <h3>No pending ID requests</h3>
                    <p>When users click Request Company ID in My Profile, their requests appear here.</p>
                </div>
            @endif
        </section>

        <section class="panel" aria-labelledby="all-users-id-title">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">WORKSPACE ACCOUNTS</p>
                    <h2 id="all-users-id-title">All active accounts</h2>
                    <p>Select any verified user with an ID photo to generate or reprint their ID</p>
                </div>
                <span class="quiet-label">{{ $companyUsers->count() }} account(s)</span>
            </div>

            <div class="emp-list" role="list">
                @foreach ($companyUsers as $account)
                    <div class="emp-list-row" role="listitem">
                        <div>
                            <strong>{{ $account->employee?->name ?? $account->name }}</strong>
                            <small>
                                {{ ucwords(str_replace('_', ' ', (string) $account->getRoleNames()->first())) }}
                                @if ($account->employee)
                                    · {{ $account->employee->employee_no }} · {{ $account->employee->department?->name }}
                                @endif
                            </small>
                        </div>
                        <div class="hr-row-meta">
                            @if ($account->hasIdPhoto())
                                <a class="hr-btn-secondary" href="{{ route('id-maker.show', $account) }}">Make ID →</a>
                            @else
                                <span class="emp-pill emp-pill--pending">No ID photo</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</main>
@endsection
