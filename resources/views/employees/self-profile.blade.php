@extends('layouts.workspace')

@section('title', 'My profile')
@section('breadcrumb', 'My profile')

@section('content')
<main class="content" id="main-content">
    <div class="page-heading">
        <div>
            <p class="eyebrow editorial-edition-label">ACCOUNT &amp; VERIFICATION</p>
            <h1>My profile</h1>
            <p class="page-description editorial-deck">Complete your personal profile and upload an ID photo so HR can issue your Company ID and QR card.</p>
        </div>
        @if ($user->hasCompleteProfile())
            <span class="build-badge emp-badge-active"><span class="status-dot"></span>Profile verified</span>
        @else
            <span class="build-badge"><span class="status-dot"></span>Profile setup required</span>
        @endif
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

    @if (! $user->hasCompleteProfile())
        <section class="setup-notice" aria-labelledby="profile-setup-alert">
            <span class="notice-icon" aria-hidden="true">!</span>
            <div>
                <p class="editorial-section-label">ACTION REQUIRED</p>
                <h2 id="profile-setup-alert">Complete your profile and upload an ID photo</h2>
                <p class="editorial-editor-note">Your contact number, birthdate, and ID photo are required before HR can create your printable Company ID.</p>
            </div>
        </section>
    @endif

    <div class="dashboard-grid emp-dashboard-grid">
        <section class="panel employee-form-panel" aria-labelledby="profile-form-heading">
            <div class="panel-heading">
                <div>
                    <p class="editorial-section-label">PERSONAL INFORMATION</p>
                    <h2 id="profile-form-heading">{{ $user->name }}</h2>
                    <p>{{ $user->email }} · Role: {{ ucwords(str_replace('_', ' ', (string) $user->getRoleNames()->first())) }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="dept-create-form">
                @csrf
                @method('PUT')

                <div class="profile-photo-row">
                    @if ($user->hasIdPhoto())
                        <img class="profile-photo-preview" src="{{ route('profile.photo', $user) }}" alt="Uploaded ID photo for {{ $user->name }}">
                    @else
                        <div class="profile-photo-placeholder" aria-hidden="true">No photo</div>
                    @endif
                    <div class="employee-field" style="flex: 1;">
                        <label for="id_photo">ID photo @if(! $user->hasIdPhoto())<span class="required-asterisk" aria-hidden="true">*</span>@else<span>Optional to replace</span>@endif</label>
                        <input class="auth-input" id="id_photo" name="id_photo" type="file" accept="image/png,image/jpeg,image/webp" @if(! $user->hasIdPhoto()) required @endif>
                        <p class="employee-field-hint">JPG, PNG, or WEBP up to 2 MB. Stored privately and used on your Company ID card.</p>
                    </div>
                </div>

                <div class="employee-form-grid">
                    <div class="employee-field">
                        <label for="phone">Contact number <span class="required-asterisk" aria-hidden="true">*</span></label>
                        <input class="auth-input" id="phone" name="phone" value="{{ old('phone', $user->phone ?? $employee?->contact) }}" maxlength="40" required>
                    </div>
                    <div class="employee-field">
                        <label for="birthdate">Date of birth <span class="required-asterisk" aria-hidden="true">*</span></label>
                        <input class="auth-input" id="birthdate" name="birthdate" type="date" value="{{ old('birthdate', $user->birthdate?->format('Y-m-d') ?? $employee?->birthdate?->format('Y-m-d')) }}" required>
                    </div>
                    <div class="employee-field employee-field-full">
                        <label for="address">Address <span>Optional</span></label>
                        <textarea class="auth-input employee-textarea" id="address" name="address" rows="2" maxlength="1000">{{ old('address', $user->address ?? $employee?->address) }}</textarea>
                    </div>
                </div>

                <button class="employee-primary-button" type="submit">Save profile &amp; photo</button>
            </form>
        </section>

        <div class="emp-column">
            <section class="panel" aria-labelledby="id-request-heading">
                <div class="panel-heading">
                    <div>
                        <p class="editorial-section-label">COMPANY ID &amp; QR</p>
                        <h2 id="id-request-heading">Request Company ID</h2>
                        <p>Required for QR attendance scanning</p>
                    </div>
                    @if ($latestIdRequest)
                        <span class="emp-pill emp-pill--{{ $latestIdRequest->status === 'issued' ? 'approved' : ($latestIdRequest->status === 'pending' ? 'pending' : 'rejected') }}">
                            {{ ucfirst($latestIdRequest->status) }}
                        </span>
                    @endif
                </div>

                @if ($latestIdRequest && $latestIdRequest->status === 'pending')
                    <p class="employee-field-hint" style="margin-top: 14px;">
                        Your Company ID request ({{ ucfirst($latestIdRequest->request_type) }}) was submitted on
                        {{ \Illuminate\Support\Carbon::parse($latestIdRequest->created_at, 'UTC')->timezone('Asia/Manila')->format('M j, Y · g:i A') }}
                        and is awaiting HR processing.
                    </p>
                @elseif (! $user->hasCompleteProfile())
                    <p class="employee-field-hint" style="margin-top: 14px;">
                        Complete your personal details and upload an ID photo first to enable Company ID requests.
                    </p>
                @else
                    <form method="POST" action="{{ route('profile.id-request') }}" class="dept-create-form">
                        @csrf
                        <input type="hidden" name="request_type" value="{{ $latestIdRequest?->status === 'issued' ? 'replacement' : 'new' }}">
                        <div class="employee-field">
                            <label for="id_reason">Note / reason <span>Optional</span></label>
                            <input class="auth-input" id="id_reason" name="reason" maxlength="500" placeholder="{{ $latestIdRequest?->status === 'issued' ? 'e.g. Lost or damaged ID card' : 'e.g. New employee ID issuance' }}">
                        </div>
                        <button class="employee-primary-button" type="submit">
                            {{ $latestIdRequest?->status === 'issued' ? 'Request ID replacement' : 'Request Company ID' }}
                        </button>
                    </form>
                @endif
            </section>

            @if ($user->hasRole('employee'))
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
                    <section class="panel" aria-labelledby="profile-details-heading">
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
                                <dt>Department</dt>
                                <dd>{{ $employee->department->name }}</dd>
                            </div>
                            <div class="employee-profile-item">
                                <dt>Position</dt>
                                <dd>{{ $employee->position->name }}</dd>
                            </div>
                            <div class="employee-profile-item">
                                <dt>Employment type</dt>
                                <dd>{{ ucfirst(str_replace('_', ' ', $employee->employment_type)) }}</dd>
                            </div>
                            <div class="employee-profile-item">
                                <dt>Hire date</dt>
                                <dd>{{ $employee->hire_date->format('M j, Y') }}</dd>
                            </div>
                        </dl>

                        <p class="employee-form-note">Profile changes are managed by HR. Sensitive identifiers, salary, and bank details are not shown here.</p>
                    </section>
                @endif
            @endif
        </div>
    </div>
</main>
@endsection
