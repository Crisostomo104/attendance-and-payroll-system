<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $role = $user->getRoleNames()->first();

        if ($role === 'employee') {
            return $this->employeeDashboard($user);
        }

        if ($role === 'hr_officer') {
            return $this->hrDashboard($user);
        }

        $canViewEmployees = $user->can('viewAll', Employee::class);
        $canReviewActivations = $user->can('viewAny', Employee::class);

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
            'finance_approver' => 'finance_approver',
            'system_admin' => 'system_admin',
        ];
        $dashboard['theme'] = $dashboardThemes[$role] ?? 'workforce';

        return view('dashboard', compact('dashboard', 'activeEmployeesCount', 'pendingEmployeeActivationsCount'));
    }

    private function employeeDashboard(User $user): View
    {
        $nowManila = now('Asia/Manila');
        $today = $nowManila->toDateString();
        $monthStart = $nowManila->copy()->startOfMonth()->toDateString();
        $monthEnd = $nowManila->copy()->endOfMonth()->toDateString();

        $employeeRecord = Employee::query()
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->getKey())
            ->first();

        $isLinked = $employeeRecord !== null;
        $isActive = $employeeRecord !== null && $employeeRecord->status->value === 'active';
        $activeEmployee = $isActive ? $employeeRecord : null;

        $todayShift = null;
        $todaySession = null;
        $monthAttendanceCount = 0;
        $recentAttendance = collect();
        $pendingRequestsCount = 0;
        $totalRequestsCount = 0;
        $recentRequests = collect();
        $leaveBalances = collect();
        $totalLeaveCredits = 0.0;
        $recentPayslips = collect();
        $issuedPayslipsCount = 0;

        if ($activeEmployee !== null) {
            $shiftIsEffective = $activeEmployee->shift_is_active !== false
                && ($activeEmployee->shift_effective_from === null
                    || $activeEmployee->shift_effective_from->toDateString() <= $today)
                && ($activeEmployee->shift_effective_to === null
                    || $activeEmployee->shift_effective_to->toDateString() >= $today);

            if ($shiftIsEffective && filled($activeEmployee->shift_name)) {
                $todayShift = (object) [
                    'name' => $activeEmployee->shift_name,
                    'start_time' => $activeEmployee->shift_start_time,
                    'end_time' => $activeEmployee->shift_end_time,
                    'grace_minutes' => $activeEmployee->shift_grace_minutes,
                ];
            }

            $todaySession = DB::table('attendance')
                ->where('employee_id', $activeEmployee->getKey())
                ->where('work_date', $today)
                ->select(
                    'id',
                    'status',
                    'work_date',
                    'time_in_at as time_in',
                    'time_out_at as time_out',
                )
                ->first();

            $monthAttendanceCount = DB::table('attendance')
                ->where('employee_id', $activeEmployee->getKey())
                ->whereBetween('work_date', [$monthStart, $monthEnd])
                ->count();

            $recentAttendance = DB::table('attendance')
                ->where('employee_id', $activeEmployee->getKey())
                ->orderByDesc('work_date')
                ->limit(5)
                ->select(
                    'work_date',
                    'status',
                    'time_in_at as time_in',
                    'time_out_at as time_out',
                )
                ->get();

            $pendingRequestsCount = DB::table('requests')
                ->where('employee_id', $activeEmployee->getKey())
                ->where('status', 'pending')
                ->count();

            $totalRequestsCount = DB::table('requests')
                ->where('employee_id', $activeEmployee->getKey())
                ->count();

            $recentRequests = DB::table('requests')
                ->where('employee_id', $activeEmployee->getKey())
                ->orderByDesc('created_at')
                ->limit(5)
                ->select('type', 'date_from', 'date_to', 'hours', 'status', 'created_at')
                ->get();

            $leaveBalances = DB::table('requests')
                ->where('employee_id', $activeEmployee->getKey())
                ->where('leave_type_is_active', 1)
                ->whereNotNull('leave_balance_amount')
                ->groupBy('leave_type_name', 'leave_type_code')
                ->orderBy('leave_type_name')
                ->selectRaw('leave_type_name as name, leave_type_code as code, SUM(leave_balance_amount) as available_balance')
                ->get();

            $totalLeaveCredits = (float) $leaveBalances->sum('available_balance');

            $issuedPayslipsCount = DB::table('payroll')
                ->where('employee_id', $activeEmployee->getKey())
                ->whereNotNull('issued_at')
                ->count();

            $recentPayslips = DB::table('payroll')
                ->where('employee_id', $activeEmployee->getKey())
                ->whereNotNull('issued_at')
                ->orderByDesc('issued_at')
                ->limit(2)
                ->select(
                    'public_id',
                    'issued_at',
                    'date_from',
                    'date_to',
                    'pay_date',
                    'run_type',
                )
                ->get();
        }

        $upcomingHolidays = DB::table('holidays')
            ->where(function ($query) use ($user): void {
                $query->where('company_id', $user->company_id)
                    ->orWhereNull('company_id');
            })
            ->where('date', '>=', $today)
            ->orderBy('date')
            ->limit(3)
            ->select('date', 'name', 'type')
            ->get();

        $profileState = match (true) {
            $isActive => 'active',
            $isLinked => 'pending',
            default => 'unlinked',
        };

        $attendanceTodayLabel = match (true) {
            ! $isActive => 'Unavailable',
            $todaySession !== null && $todaySession->time_out !== null => 'Completed',
            $todaySession !== null && $todaySession->time_in !== null => 'Clocked in',
            $todayShift !== null => 'Scheduled',
            default => 'No log today',
        };

        $shiftLabel = null;
        if ($todayShift !== null && filled($todayShift->start_time) && filled($todayShift->end_time)) {
            $shiftLabel = Carbon::parse($todayShift->start_time)->format('g:i A')
                .' – '.Carbon::parse($todayShift->end_time)->format('g:i A');
        }

        return view('dashboards.employee', [
            'user' => $user,
            'employee' => $activeEmployee,
            'profileState' => $profileState,
            'today' => $nowManila,
            'todayShift' => $todayShift,
            'shiftLabel' => $shiftLabel,
            'todaySession' => $todaySession,
            'attendanceTodayLabel' => $attendanceTodayLabel,
            'monthAttendanceCount' => $monthAttendanceCount,
            'recentAttendance' => $recentAttendance,
            'pendingRequestsCount' => $pendingRequestsCount,
            'totalRequestsCount' => $totalRequestsCount,
            'recentRequests' => $recentRequests,
            'leaveBalances' => $leaveBalances,
            'totalLeaveCredits' => $totalLeaveCredits,
            'issuedPayslipsCount' => $issuedPayslipsCount,
            'recentPayslips' => $recentPayslips,
            'upcomingHolidays' => $upcomingHolidays,
        ]);
    }

    private function hrDashboard(User $user): View
    {
        $nowManila = now('Asia/Manila');
        $today = $nowManila->toDateString();
        $companyId = $user->company_id;

        $activeEmployeesCount = Employee::query()
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->count();

        $pendingEmployeesCount = Employee::query()
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->count();

        $totalEmployeesCount = Employee::query()
            ->where('company_id', $companyId)
            ->count();

        $unlinkedEmployeeUsersCount = User::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->where('name', 'employee')
                ->where('guard_name', 'web'))
            ->whereDoesntHave('employee')
            ->count();

        $presentTodayCount = DB::table('attendance')
            ->where('company_id', $companyId)
            ->where('work_date', $today)
            ->distinct('employee_id')
            ->count('employee_id');

        $pendingRequestsCount = DB::table('requests')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->count();

        $openCorrectionsCount = DB::table('attendance')
            ->where('company_id', $companyId)
            ->where('correction_status', 'pending')
            ->count();

        $pendingIdRequestsCount = DB::table('id_card_requests')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->count();

        $departmentsCount = DB::table('employees')
            ->where('company_id', $companyId)
            ->whereNotNull('department_name')
            ->distinct()
            ->count('department_name');

        $recentEmployees = Employee::query()
            ->where('company_id', $companyId)
            ->latest('created_at')
            ->limit(6)
            ->get();

        $departmentBreakdown = DB::table('employees')
            ->where('company_id', $companyId)
            ->groupBy('department_name')
            ->orderBy('department_name')
            ->selectRaw("COALESCE(department_name, 'Unassigned') as department_name, COUNT(CASE WHEN status = 'active' THEN 1 END) as active_count, COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count")
            ->get();

        $pendingRequests = DB::table('requests as r')
            ->join('employees as e', 'e.id', '=', 'r.employee_id')
            ->where('r.company_id', $companyId)
            ->where('r.status', 'pending')
            ->orderByDesc('r.created_at')
            ->limit(5)
            ->select('r.type', 'r.date_from', 'r.date_to', 'r.hours', 'r.status', 'e.name as employee_name', 'e.employee_no')
            ->get();

        $recentHrAudit = DB::table('audit_logs')
            ->where('company_id', $companyId)
            ->where(function ($query): void {
                $query->where('subject_type', 'Employee')
                    ->orWhere('action', 'like', 'employee.%');
            })
            ->orderByDesc('occurred_at')
            ->limit(5)
            ->select('action', 'subject_type', 'occurred_at')
            ->get();

        return view('dashboards.hr', [
            'user' => $user,
            'today' => $nowManila,
            'activeEmployeesCount' => $activeEmployeesCount,
            'pendingEmployeesCount' => $pendingEmployeesCount,
            'totalEmployeesCount' => $totalEmployeesCount,
            'unlinkedEmployeeUsersCount' => $unlinkedEmployeeUsersCount,
            'presentTodayCount' => $presentTodayCount,
            'pendingRequestsCount' => $pendingRequestsCount,
            'openCorrectionsCount' => $openCorrectionsCount,
            'pendingIdRequestsCount' => $pendingIdRequestsCount,
            'departmentsCount' => $departmentsCount,
            'recentEmployees' => $recentEmployees,
            'departmentBreakdown' => $departmentBreakdown,
            'pendingRequests' => $pendingRequests,
            'recentHrAudit' => $recentHrAudit,
        ]);
    }
}
