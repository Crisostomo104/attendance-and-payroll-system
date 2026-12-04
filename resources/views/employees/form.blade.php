@extends('layouts.workspace')

@section('title', $isEditing ? 'Edit employee' : 'Add employee')
@section('breadcrumb', 'Employee directory')

@section('content')
<main class="content" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">PEOPLE OPERATIONS</p>
            <h1>{{ $isEditing ? 'Edit employee profile' : 'Add employee profile' }}</h1>
            <p class="page-description editorial-deck">Only required profile information is collected here. Sensitive IDs, salary, bank details, and documents use separate approval-controlled workflows.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="employee-alert employee-alert-error" role="alert">
            <p>Please review the highlighted fields.</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel employee-form-panel">
        <form method="POST" action="{{ $isEditing ? route('employees.update', $employee) : route('employees.store') }}">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div class="employee-form-grid">
                <div class="employee-field">
                    <label for="employee_no">Employee number</label>
                    <input class="auth-input" id="employee_no" name="employee_no" value="{{ old('employee_no', $employee->employee_no) }}" maxlength="50" autocomplete="off" required>
                    @error('employee_no') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field">
                    <label for="user_public_id">Pre-created Employee account <span>Optional</span></label>
                    <select class="auth-input" id="user_public_id" name="user_public_id">
                        <option value="">Do not link an account yet</option>
                        @foreach ($employeeAccounts as $account)
                            <option value="{{ $account->public_id }}" @if (old('user_public_id', $employee->user?->public_id) === $account->public_id) selected @endif>
                                {{ $account->name }} ({{ $account->email }})
                            </option>
                        @endforeach
                    </select>
                    <p class="employee-field-hint">Only active, unlinked Employee accounts in this company are available. On edit, leaving this blank keeps an existing link.</p>
                    @error('user_public_id') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field">
                    <label for="name">Full name</label>
                    <input class="auth-input" id="name" name="name" value="{{ old('name', $employee->name) }}" maxlength="255" autocomplete="name" required>
                    @error('name') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field">
                    <label for="birthdate">Date of birth</label>
                    <input class="auth-input" id="birthdate" name="birthdate" type="date" value="{{ old('birthdate', $employee->birthdate?->format('Y-m-d')) }}" required>
                    @error('birthdate') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field">
                    <label for="contact">Contact details</label>
                    <input class="auth-input" id="contact" name="contact" value="{{ old('contact', $employee->contact) }}" maxlength="255" autocomplete="tel" required>
                    @error('contact') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field employee-field-full">
                    <label for="address">Address <span>Optional</span></label>
                    <textarea class="auth-input employee-textarea" id="address" name="address" rows="3" maxlength="2000" autocomplete="street-address">{{ old('address', $employee->address) }}</textarea>
                    @error('address') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field">
                    <label for="department">Department</label>
                    <input class="auth-input" id="department" name="department" value="{{ old('department', $employee->department?->name) }}" maxlength="100" required>
                    @error('department') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field">
                    <label for="position">Position</label>
                    <input class="auth-input" id="position" name="position" value="{{ old('position', $employee->position?->name) }}" maxlength="100" required>
                    @error('position') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field">
                    <label for="employment_type">Employment type</label>
                    <input class="auth-input" id="employment_type" name="employment_type" value="{{ old('employment_type', $employee->employment_type) }}" maxlength="50" placeholder="Enter the approved employment type" required>
                    @error('employment_type') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
                <div class="employee-field">
                    <label for="hire_date">Hire date</label>
                    <input class="auth-input" id="hire_date" name="hire_date" type="date" value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}" required>
                    @error('hire_date') <p class="employee-field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            @unless ($isEditing)
                <p class="employee-form-note">New employee profiles stay pending until a different Finance approver activates them.</p>
            @endunless

            <div class="employee-form-actions">
                <a class="employee-secondary-button" href="{{ route('employees.index') }}">Cancel</a>
                <button class="employee-primary-button" type="submit">{{ $isEditing ? 'Save changes' : 'Create employee profile' }}</button>
            </div>
        </form>
    </section>
</main>
@endsection
