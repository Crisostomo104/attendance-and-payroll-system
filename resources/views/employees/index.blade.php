@extends('layouts.workspace')

@section('title', 'Employee directory')
@section('breadcrumb', 'Employee directory')

@section('content')
<main class="content" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">PEOPLE OPERATIONS</p>
            <h1>Employee directory</h1>
            <p class="page-description editorial-deck">Manage employee profiles with role-based access and separate Finance activation.</p>
        </div>
        @can('create', App\Models\Employee::class)
            <a class="employee-primary-link" href="{{ route('employees.create') }}">Add employee</a>
        @endcan
    </div>

    @if (session('status'))
        <div class="employee-alert employee-alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="panel employee-directory-panel" aria-labelledby="employee-directory-heading">
        <div class="employee-toolbar">
            <div>
                <p class="editorial-section-label">EMPLOYEE RECORDS</p>
                <h2 id="employee-directory-heading">Directory</h2>
                <p class="employee-count">{{ $employees->total() }} {{ $employees->total() === 1 ? 'record' : 'records' }}</p>
            </div>
            <form class="employee-search" method="GET" action="{{ route('employees.index') }}">
                <label class="sr-only" for="employee-search">Search by employee number, name, or department</label>
                <input class="auth-input" id="employee-search" name="search" type="search" value="{{ $search }}" placeholder="Search employees">
                <button class="employee-secondary-button" type="submit">Search</button>
            </form>
        </div>

        @if ($employees->isEmpty())
            <div class="employee-empty-state">
                <h3>{{ $search !== '' ? 'No matching employees' : 'No employee profiles yet' }}</h3>
                <p>{{ $search !== '' ? 'Try another employee number, name, or department.' : 'Profiles created by HR will appear here after they are saved.' }}</p>
                @can('create', App\Models\Employee::class)
                    @if ($search === '')
                        <a class="employee-secondary-button" href="{{ route('employees.create') }}">Add the first employee</a>
                    @endif
                @endcan
            </div>
        @else
            <div class="employee-list">
                @foreach ($employees as $employee)
                    <article class="employee-card">
                        <div class="employee-card-main">
                            <div class="employee-card-heading">
                                <div>
                                    <p class="employee-number">{{ $employee->employee_no }}</p>
                                    <h3>{{ $employee->name }}</h3>
                                </div>
                                <span class="employee-status employee-status-{{ $employee->status->value }}">{{ $employee->status->label() }}</span>
                            </div>
                            <p class="employee-position">{{ $employee->department->name }} <span aria-hidden="true">·</span> {{ $employee->position->name }}</p>
                            @can('view', $employee)
                                <p class="employee-meta">{{ $employee->employment_type }} <span aria-hidden="true">·</span> Hired {{ $employee->hire_date->format('M j, Y') }}</p>
                            @endcan
                        </div>
                        <div class="employee-card-actions">
                            @can('update', $employee)
                                <a class="employee-secondary-button" href="{{ route('employees.qr.show', $employee) }}">QR card</a>
                                <a class="employee-secondary-button" href="{{ route('employees.edit', $employee) }}">Edit profile</a>
                            @endcan
                            @can('activate', $employee)
                                <form method="POST" action="{{ route('employees.activate', $employee) }}">
                                    @csrf
                                    <button class="employee-primary-button" type="submit">Activate employee</button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="employee-pagination">{{ $employees->links() }}</div>
        @endif
    </section>

    <footer class="content-footer">
        <span>PayTrust · Philippines</span>
        <span>Employee profiles are access controlled and audited</span>
    </footer>
</main>
@endsection
