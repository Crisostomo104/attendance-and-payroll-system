<?php

use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Middleware\EnsureTwoFactorConfirmed;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'hrms-payroll',
    ]);
});

Route::middleware(['auth', 'password.confirm'])->get('/security/two-factor-setup', function () {
    return view('auth.two-factor-setup');
})->name('security.two-factor.setup');

Route::view('/privacy-policy', 'legal.privacy-policy')->name('privacy-policy');
Route::view('/terms-of-service', 'legal.terms-of-service')->name('terms-of-service');
Route::view('/cookie-policy', 'legal.cookie-policy')->name('cookie-policy');

Route::middleware('auth')->group(function () {
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])
        ->name('password.change.edit');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.change.update');
});

Route::view('/', 'landing')->name('landing');

Route::middleware(['auth', EnsureTwoFactorConfirmed::class])->get('/dashboard', function (Request $request) {
    $user = $request->user();
    $role = $user->getRoleNames()->first();
    $canViewEmployees = $user->can('viewAll', Employee::class);
    $canReviewActivations = $user->can('viewAny', Employee::class);
    $hasLinkedEmployeeProfile = $role === 'employee' && $user->employee()->exists();

    $activeEmployeesCount = $canViewEmployees
        ? Employee::query()
            ->where('company_id', $user->company_id)
            ->where('status', 'active')
            ->count()
        : null;

    $pendingEmployeeActivationsCount = $canReviewActivations
        ? Employee::query()
            ->where('company_id', $user->company_id)
            ->where('status', 'pending')
            ->when(! $canViewEmployees, fn ($query) => $query->where('created_by', '!=', $user->getKey()))
            ->count()
        : null;

    $dashboardProfiles = [
        'employee' => [
            'eyebrow' => 'EMPLOYEE SELF-SERVICE',
            'title' => 'Employee dashboard',
            'description' => 'Your personal workspace for profile, attendance, requests, and pay information.',
            'noticeTitle' => 'Your employee workspace',
            'notice' => $hasLinkedEmployeeProfile
                ? 'Your employee profile is linked. Attendance, requests, and payroll are still in development.'
                : 'Your account needs to be linked to an employee profile before profile details are available. Attendance, requests, and payroll are still in development.',
            'cards' => [
                ['label' => 'Employee profile', 'value' => $hasLinkedEmployeeProfile ? 'Linked' : 'Not linked', 'caption' => 'HR manages account-to-profile linking', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Attendance', 'value' => 'Coming soon', 'caption' => 'Attendance features are in development', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'Requests', 'value' => 'Coming soon', 'caption' => 'Request workflows are in development', 'tone' => 'icon-amber', 'isText' => true],
                ['label' => 'Payroll', 'value' => 'Not configured', 'caption' => 'No payroll amounts are available', 'tone' => 'icon-green', 'isText' => true],
            ],
        ],
        'supervisor' => [
            'eyebrow' => 'TEAM OPERATIONS',
            'title' => 'Supervisor dashboard',
            'description' => 'A role-focused view for team coordination and approvals.',
            'noticeTitle' => 'Team tools are in development',
            'notice' => 'Team assignments, attendance review, and request approvals are not available in this build yet.',
            'cards' => [
                ['label' => 'Team roster', 'value' => 'Not configured', 'caption' => 'Team assignments are not available yet', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Attendance review', 'value' => 'Coming soon', 'caption' => 'Attendance workflows are in development', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'Request approvals', 'value' => 'Coming soon', 'caption' => 'Approval workflows are in development', 'tone' => 'icon-amber', 'isText' => true],
                ['label' => 'Team reports', 'value' => 'Coming soon', 'caption' => 'Reports are not available yet', 'tone' => 'icon-green', 'isText' => true],
            ],
        ],
        'hr_officer' => [
            'eyebrow' => 'PEOPLE OPERATIONS',
            'title' => 'HR Officer dashboard',
            'description' => 'Manage employee records and monitor profile activation progress.',
            'noticeTitle' => 'Employee profile tools are available',
            'notice' => 'The employee directory and profile management are available. Finance separately activates new employee profiles.',
            'cards' => [
                ['label' => 'Employee directory', 'value' => 'Available', 'caption' => 'Browse and manage employee profiles', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Active employees', 'value' => $activeEmployeesCount ?? '—', 'caption' => $activeEmployeesCount === null ? 'Not available to this role' : 'Active employee profiles', 'tone' => 'icon-green', 'isText' => false],
                ['label' => 'Awaiting activation', 'value' => $pendingEmployeeActivationsCount ?? '—', 'caption' => $pendingEmployeeActivationsCount === null ? 'Not available to this role' : 'Profiles awaiting Finance', 'tone' => 'icon-amber', 'isText' => false],
                ['label' => 'Attendance and payroll', 'value' => 'Coming soon', 'caption' => 'These modules are in development', 'tone' => 'icon-blue', 'isText' => true],
            ],
        ],
        'payroll_officer' => [
            'eyebrow' => 'PAYROLL OPERATIONS',
            'title' => 'Payroll Officer dashboard',
            'description' => 'A role-focused workspace for payroll preparation and payslip operations.',
            'noticeTitle' => 'Payroll is not configured',
            'notice' => 'Payroll processing is not connected yet. No earnings, deductions, or payslip amounts are being calculated.',
            'cards' => [
                ['label' => 'Payroll runs', 'value' => 'Not configured', 'caption' => 'Payroll calculations are unavailable', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Pay rules', 'value' => 'Not configured', 'caption' => 'Approved payroll rules are required', 'tone' => 'icon-amber', 'isText' => true],
                ['label' => 'Payslips', 'value' => 'Coming soon', 'caption' => 'Payslip generation is in development', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'Payroll reports', 'value' => 'Coming soon', 'caption' => 'Reports are not available yet', 'tone' => 'icon-green', 'isText' => true],
            ],
        ],
        'finance_approver' => [
            'eyebrow' => 'FINANCE APPROVALS',
            'title' => 'Finance Approver dashboard',
            'description' => 'Review employee activation requests and track finance workflows.',
            'noticeTitle' => 'Employee activation is available',
            'notice' => 'Finance can review and activate eligible employee profiles. Payroll approvals and financial reports are not available yet.',
            'cards' => [
                ['label' => 'Pending activations', 'value' => $pendingEmployeeActivationsCount ?? '—', 'caption' => $pendingEmployeeActivationsCount === null ? 'Not available to this role' : 'Profiles awaiting your review', 'tone' => 'icon-amber', 'isText' => false],
                ['label' => 'Employee directory', 'value' => 'Available', 'caption' => 'View employee profiles', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Payroll approvals', 'value' => 'Coming soon', 'caption' => 'Payroll is not configured', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'Finance reports', 'value' => 'Coming soon', 'caption' => 'Reports are not available yet', 'tone' => 'icon-green', 'isText' => true],
            ],
        ],
        'it_admin' => [
            'eyebrow' => 'IT OPERATIONS',
            'title' => 'IT Admin dashboard',
            'description' => 'A role-focused view for account protection and system administration.',
            'noticeTitle' => 'Administrative tools are in development',
            'notice' => 'Two-step verification is required for workspace access. User management, system settings, and access review tools are not available yet.',
            'cards' => [
                ['label' => 'Account protection', 'value' => '2FA required', 'caption' => 'Two-step verification gates workspace access', 'tone' => 'icon-green', 'isText' => true],
                ['label' => 'User management', 'value' => 'Coming soon', 'caption' => 'Account administration is not available yet', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Access review', 'value' => 'Coming soon', 'caption' => 'Access review tools are in development', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'System settings', 'value' => 'Coming soon', 'caption' => 'System configuration is not available yet', 'tone' => 'icon-amber', 'isText' => true],
            ],
        ],
        'auditor' => [
            'eyebrow' => 'AUDIT AND ASSURANCE',
            'title' => 'Auditor dashboard',
            'description' => 'A role-focused view for audit evidence and verification workflows.',
            'noticeTitle' => 'Audit viewer is not available yet',
            'notice' => 'Audit permissions are configured, but the audit log viewer and verification screens are not connected in this build.',
            'cards' => [
                ['label' => 'Audit log viewer', 'value' => 'Coming soon', 'caption' => 'The audit interface is in development', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Chain verification', 'value' => 'Coming soon', 'caption' => 'Verification tools are not available yet', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'Evidence exports', 'value' => 'Coming soon', 'caption' => 'Audit exports are not available yet', 'tone' => 'icon-amber', 'isText' => true],
                ['label' => 'Payroll review', 'value' => 'Not available', 'caption' => 'Payroll is not configured', 'tone' => 'icon-green', 'isText' => true],
            ],
        ],
        'system_admin' => [
            'eyebrow' => 'SYSTEM ADMINISTRATION',
            'title' => 'System Admin dashboard',
            'description' => 'A role-focused view for platform setup, access, and operational status.',
            'noticeTitle' => 'System administration is in progress',
            'notice' => 'Role definitions and two-step verification are in place. User administration and system configuration screens are not available yet.',
            'cards' => [
                ['label' => 'Role access', 'value' => 'Configured', 'caption' => 'Role-based access controls are enabled', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'User administration', 'value' => 'Coming soon', 'caption' => 'User management screens are not available', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'Security setup', 'value' => '2FA required', 'caption' => 'Two-step verification gates workspace access', 'tone' => 'icon-green', 'isText' => true],
                ['label' => 'System configuration', 'value' => 'In progress', 'caption' => 'Administrative settings are in development', 'tone' => 'icon-amber', 'isText' => true],
            ],
        ],
        'hr_manager' => [
            'eyebrow' => 'WORKFORCE LEADERSHIP',
            'title' => 'HR Manager dashboard',
            'description' => 'Monitor workforce records and the employee onboarding pipeline.',
            'noticeTitle' => 'Workforce overview',
            'notice' => 'Review employee records and onboarding progress. Finance activation remains a separate approval step.',
            'cards' => [
                ['label' => 'Workforce directory', 'value' => 'Available', 'caption' => 'Review employee records', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Active employees', 'value' => $activeEmployeesCount ?? '—', 'caption' => $activeEmployeesCount === null ? 'Not available to this role' : 'Active employee profiles', 'tone' => 'icon-green', 'isText' => false],
                ['label' => 'Awaiting activation', 'value' => $pendingEmployeeActivationsCount ?? '—', 'caption' => $pendingEmployeeActivationsCount === null ? 'Not available to this role' : 'Profiles awaiting Finance', 'tone' => 'icon-amber', 'isText' => false],
                ['label' => 'Attendance and payroll', 'value' => 'Coming soon', 'caption' => 'These modules are in development', 'tone' => 'icon-blue', 'isText' => true],
            ],
        ],
    ];

    $dashboard = $dashboardProfiles[$role] ?? [
        'eyebrow' => 'WORKSPACE OVERVIEW',
        'title' => 'Workforce overview',
        'description' => 'A clear view of your people operations, attendance, and payroll.',
        'noticeTitle' => 'Your workspace is being set up',
        'notice' => 'Employee profiles and Finance activation are now available. Attendance, requests, and payroll remain in development; this overview shows only data available to your role.',
        'cards' => [
            ['label' => 'Active employees', 'value' => $activeEmployeesCount ?? '—', 'caption' => $activeEmployeesCount === null ? 'Not available to this role' : 'Active employee profiles', 'tone' => 'icon-brand', 'isText' => false],
            ['label' => 'Present today', 'value' => '—', 'caption' => 'Available after attendance setup', 'tone' => 'icon-green', 'isText' => false],
            ['label' => 'Pending employee activations', 'value' => $pendingEmployeeActivationsCount ?? '—', 'caption' => $pendingEmployeeActivationsCount === null ? 'Not available to this role' : 'Employee profiles awaiting Finance activation', 'tone' => 'icon-amber', 'isText' => false],
            ['label' => 'Payroll status', 'value' => 'Not configured', 'caption' => 'No payroll amounts are shown', 'tone' => 'icon-blue', 'isText' => true],
        ],
    ];

    $dashboardThemes = [
        'employee' => 'employee',
        'supervisor' => 'supervisor',
        'hr_officer' => 'hr_officer',
        'payroll_officer' => 'payroll_officer',
        'finance_approver' => 'finance_approver',
        'it_admin' => 'it_admin',
        'auditor' => 'auditor',
        'system_admin' => 'system_admin',
        'hr_manager' => 'hr_manager',
    ];
    $dashboard['theme'] = $dashboardThemes[$role] ?? 'workforce';

    return view('dashboard', compact('dashboard', 'activeEmployeesCount', 'pendingEmployeeActivationsCount'));
})->name('dashboard');

Route::middleware(['auth', EnsureTwoFactorConfirmed::class])->group(function (): void {
    Route::get('/my-profile', [EmployeeController::class, 'ownProfile'])->name('employees.self-profile');
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/activate', [EmployeeController::class, 'activate'])->name('employees.activate');
});
