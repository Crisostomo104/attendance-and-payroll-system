@extends('layouts.workspace')

@section('title', 'Departments')
@section('breadcrumb', 'Departments')

@section('content')
<main class="content dashboard-theme dashboard-theme--hr_officer" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">PEOPLE OPERATIONS</p>
            <h1>Departments</h1>
            <p class="page-description editorial-deck">Standardize departments so HR selects from consistent options when creating employee accounts.</p>
        </div>
        <a class="hr-btn-secondary" href="{{ route('employees.create') }}">+ New employee</a>
    </div>

    @if (session('status'))
        <div class="setup-notice" role="status">
            <span class="notice-icon" aria-hidden="true">✓</span>
            <div>
                <h2>Updated</h2>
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

    <div class="dashboard-grid emp-dashboard-grid">
        <section class="panel" aria-labelledby="dept-list-title">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">ORGANIZATION</p>
                    <h2 id="dept-list-title">Configured departments</h2>
                    <p>Available in the employee creation dropdown</p>
                </div>
                <span class="quiet-label">{{ $departments->count() }} total</span>
            </div>

            @if ($departments->isNotEmpty())
                <div class="emp-list" role="list">
                    @foreach ($departments as $department)
                        <div class="emp-list-row" role="listitem">
                            <div>
                                <strong>{{ $department->name }}</strong>
                                <small>{{ $department->employees_count }} employee(s)</small>
                            </div>
                            <div class="hr-row-meta">
                                <span class="emp-pill">{{ $department->employees_count }} assigned</span>
                                @if ($department->employees_count === 0)
                                    <form method="POST" action="{{ route('departments.destroy', $department->public_id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="hr-danger-link" type="submit">Remove</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state emp-empty-compact">
                    <h3>No departments yet</h3>
                    <p>Add your first department using the form on the right.</p>
                </div>
            @endif
        </section>

        <section class="panel" aria-labelledby="dept-add-title">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">ADD DEPARTMENT</p>
                    <h2 id="dept-add-title">New department</h2>
                    <p>Create a standardized department name</p>
                </div>
            </div>

            <form method="POST" action="{{ route('departments.store') }}" class="dept-create-form">
                @csrf
                <div class="employee-field">
                    <label for="department-name">Department name</label>
                    <input class="auth-input" id="department-name" name="name" value="{{ old('name') }}" maxlength="100" placeholder="e.g. OPERATIONS, FINANCE, IT" style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase()" required>
                </div>
                <button class="employee-primary-button" type="submit">Add department</button>
            </form>
        </section>
    </div>
</main>
@endsection
