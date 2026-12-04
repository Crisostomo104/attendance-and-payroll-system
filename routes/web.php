<?php

use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PasswordChangeController;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'hrms-payroll',
    ]);
});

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

Route::middleware(['auth'])->get('/dashboard', function (Request $request) {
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
        'hr_officer' => [
            'eyebrow' => 'PEOPLE OPERATIONS',
            'title' => 'HR Officer dashboard',
            'description' => 'Manage employee records, onboarding, and profile activation progress.',
            'noticeTitle' => 'Employee profile tools are available',
            'notice' => 'The employee directory and profile management are available. Finance separately activates new employee profiles.',
            'cards' => [
                ['label' => 'Employee directory', 'value' => 'Available', 'caption' => 'Browse and manage employee profiles', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Active employees', 'value' => $activeEmployeesCount ?? '—', 'caption' => $activeEmployeesCount === null ? 'Not available to this role' : 'Active employee profiles', 'tone' => 'icon-green', 'isText' => false],
                ['label' => 'Awaiting activation', 'value' => $pendingEmployeeActivationsCount ?? '—', 'caption' => $pendingEmployeeActivationsCount === null ? 'Not available to this role' : 'Profiles awaiting Finance', 'tone' => 'icon-amber', 'isText' => false],
                ['label' => 'Attendance and payroll', 'value' => 'Coming soon', 'caption' => 'These modules are in development', 'tone' => 'icon-blue', 'isText' => true],
            ],
        ],
        'finance_approver' => [
            'eyebrow' => 'FINANCE AND PAYROLL',
            'title' => 'Finance & Payroll dashboard',
            'description' => 'Review employee activation requests and oversee payroll readiness.',
            'noticeTitle' => 'Employee activation is available',
            'notice' => 'Finance can review and activate eligible employee profiles. Payroll processing and financial reports are not available yet.',
            'cards' => [
                ['label' => 'Pending activations', 'value' => $pendingEmployeeActivationsCount ?? '—', 'caption' => $pendingEmployeeActivationsCount === null ? 'Not available to this role' : 'Profiles awaiting your review', 'tone' => 'icon-amber', 'isText' => false],
                ['label' => 'Employee directory', 'value' => 'Available', 'caption' => 'View employee profiles', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'Payroll runs', 'value' => 'Not configured', 'caption' => 'Payroll calculations are unavailable', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'Finance reports', 'value' => 'Coming soon', 'caption' => 'Reports are not available yet', 'tone' => 'icon-green', 'isText' => true],
            ],
        ],
        'system_admin' => [
            'eyebrow' => 'SYSTEM ADMINISTRATION',
            'title' => 'System Admin dashboard',
            'description' => 'A role-focused view for platform setup, access, and audit oversight.',
            'noticeTitle' => 'System administration is in progress',
            'notice' => 'Role definitions and password controls are in place. User administration, system configuration, and audit viewer screens are not available yet.',
            'cards' => [
                ['label' => 'Role access', 'value' => 'Configured', 'caption' => 'Role-based access controls are enabled', 'tone' => 'icon-brand', 'isText' => true],
                ['label' => 'User administration', 'value' => 'Coming soon', 'caption' => 'User management screens are not available', 'tone' => 'icon-blue', 'isText' => true],
                ['label' => 'Security setup', 'value' => 'Configured', 'caption' => 'Password and role controls gate workspace access', 'tone' => 'icon-green', 'isText' => true],
                ['label' => 'Audit log viewer', 'value' => 'Coming soon', 'caption' => 'The audit interface is in development', 'tone' => 'icon-amber', 'isText' => true],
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
        'hr_officer' => 'hr_officer',
        'finance_approver' => 'finance_approver',
        'system_admin' => 'system_admin',
    ];
    $dashboard['theme'] = $dashboardThemes[$role] ?? 'workforce';

    return view('dashboard', compact('dashboard', 'activeEmployeesCount', 'pendingEmployeeActivationsCount'));
})->name('dashboard');

Route::middleware(['auth'])->group(function (): void {
    Route::get('/my-profile', [EmployeeController::class, 'ownProfile'])->name('employees.self-profile');
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/activate', [EmployeeController::class, 'activate'])->name('employees.activate');
});
