@extends('layouts.workspace')

@section('title', 'Departments & positions')
@section('breadcrumb', 'Departments')

@section('content')
<main class="content dashboard-theme dashboard-theme--hr_officer" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">PEOPLE OPERATIONS</p>
            <h1>Departments &amp; positions</h1>
            <p class="page-description editorial-deck">Standardize departments and positions in uppercase so HR picks from consistent dropdowns when adding employees.</p>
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
                    <h2 id="dept-list-title">Configured departments &amp; positions</h2>
                    <p>Available in the employee creation dropdowns</p>
                </div>
                <span class="quiet-label">{{ $departments->count() }} department(s)</span>
            </div>

            @if ($departments->isNotEmpty())
                <div class="emp-list" role="list">
                    @foreach ($departments as $department)
                        <div class="dept-card-row" role="listitem">
                            <div class="emp-list-row dept-card-header">
                                <div>
                                    <strong>{{ $department->name }}</strong>
                                    <small>{{ $department->employees_count }} employee(s) · {{ $department->positions->count() }} position(s)</small>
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

                            @if ($department->positions->isNotEmpty())
                                <div class="dept-positions-wrap">
                                    @foreach ($department->positions as $position)
                                        <span class="dept-position-chip">
                                            <span>{{ $position->name }}</span>
                                            @if ($position->employees_count === 0)
                                                <form method="POST" action="{{ route('positions.destroy', $position->public_id) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="dept-chip-remove" type="submit" aria-label="Remove {{ $position->name }}">×</button>
                                                </form>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            @endif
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

        <div class="emp-column">
            <section class="panel" aria-labelledby="dept-add-title">
                <div class="panel-heading">
                    <div>
                        <p class="editorial-section-label">ADD DEPARTMENT</p>
                        <h2 id="dept-add-title">New department</h2>
                        <p>Automatically saved in capital letters</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('departments.store') }}" class="dept-create-form">
                    @csrf
                    <div class="employee-field">
                        <label for="department-name">Department name <span class="required-asterisk" aria-hidden="true">*</span></label>
                        <input class="auth-input" id="department-name" name="name" value="{{ old('name') }}" maxlength="100" placeholder="e.g. OPERATIONS, FINANCE, IT" style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase()" required>
                    </div>
                    <button class="employee-primary-button" type="submit">Add department</button>
                </form>
            </section>

            <section class="panel" aria-labelledby="pos-add-title">
                <div class="panel-heading">
                    <div>
                        <p class="editorial-section-label">ADD POSITION</p>
                        <h2 id="pos-add-title">New position</h2>
                        <p>Assign an uppercase position under a department</p>
                    </div>
                </div>

                @if ($departments->isNotEmpty())
                    <form method="POST" action="{{ route('positions.store') }}" class="dept-create-form">
                        @csrf
                        <div class="employee-field">
                            <label for="position-department">Department <span class="required-asterisk" aria-hidden="true">*</span></label>
                            <select class="auth-input" id="position-department" name="department_public_id" required>
                                <option value="">Select a department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->public_id }}" @selected(old('department_public_id') === $department->public_id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="employee-field">
                            <label for="position-name">Position name <span class="required-asterisk" aria-hidden="true">*</span></label>
                            <input class="auth-input" id="position-name" name="position_name" value="{{ old('position_name') }}" maxlength="100" placeholder="e.g. ACCOUNTANT, HR SPECIALIST" style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase()" required>
                        </div>
                        <button class="employee-primary-button" type="submit">Add position</button>
                    </form>
                @else
                    <p class="employee-field-hint" style="margin-top: 14px;">Add a department first before creating positions.</p>
                @endif
            </section>
        </div>
    </div>
</main>
@endsection
