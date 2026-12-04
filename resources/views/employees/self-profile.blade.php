@extends('layouts.workspace')

@section('title', 'My profile')
@section('breadcrumb', 'My profile')

@section('content')
<main class="content" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">EMPLOYEE SELF-SERVICE</p>
            <h1>My profile</h1>
            <p class="page-description editorial-deck">View the employee information linked to your account.</p>
        </div>
    </div>

    @if (! $employee)
        <section class="panel employee-empty-state" aria-labelledby="profile-unlinked-heading">
            <h2 id="profile-unlinked-heading">Your account is not linked yet</h2>
            <p>Ask HR to link your Employee account to your employee profile.</p>
        </section>
    @elseif ($employee->status->value !== 'active')
        <section class="panel employee-empty-state" aria-labelledby="profile-pending-heading">
            <h2 id="profile-pending-heading">Profile awaiting activation</h2>
            <p>Finance must activate your employee profile before its details are available here. Contact HR if you need help.</p>
        </section>
    @else
        <section class="panel employee-form-panel" aria-labelledby="profile-details-heading">
            <div class="employee-toolbar">
                <div>
                    <p class="editorial-section-label">EMPLOYEE RECORD</p>
                    <h2 id="profile-details-heading">{{ $employee->name }}</h2>
                    <p class="employee-count">{{ $employee->employee_no }}</p>
                </div>
                <span class="employee-status employee-status-active">{{ $employee->status->label() }}</span>
            </div>

            <dl class="employee-profile-grid">
                <div class="employee-profile-item">
                    <dt>Date of birth</dt>
                    <dd>{{ $employee->birthdate->format('M j, Y') }}</dd>
                </div>
                <div class="employee-profile-item">
                    <dt>Contact</dt>
                    <dd>{{ $employee->contact }}</dd>
                </div>
                <div class="employee-profile-item">
                    <dt>Department</dt>
                    <dd>{{ $employee->department->name }}</dd>
                </div>
                <div class="employee-profile-item">
                    <dt>Position</dt>
                    <dd>{{ $employee->position->name }}</dd>
                </div>
                <div class="employee-profile-item">
                    <dt>Employment type</dt>
                    <dd>{{ $employee->employment_type }}</dd>
                </div>
                <div class="employee-profile-item">
                    <dt>Hire date</dt>
                    <dd>{{ $employee->hire_date->format('M j, Y') }}</dd>
                </div>
            </dl>

            <p class="employee-form-note">Profile changes are managed by HR. Sensitive identifiers, salary, and bank details are not shown here.</p>
        </section>
    @endif
</main>
@endsection
