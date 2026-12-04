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
        $currentYear = (int) $nowManila->year;

        $employeeRecord = Employee::query()
            ->with(['department', 'position'])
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
            $todayShift = DB::table('employee_shifts')
                ->join('shifts', 'shifts.id', '=', 'employee_shifts.shift_id')
                ->where('employee_shifts.employee_id', $activeEmployee->id)
                ->where('employee_shifts.effective_from', '<=', $today)
                ->where(function ($query) use ($today): void {
                    $query->whereNull('employee_shifts.effective_to')
                        ->orWhere('employee_shifts.effective_to', '>=', $today);
                })
                ->where('shifts.is_active', true)
                ->orderByDesc('employee_shifts.effective_from')
                ->select('shifts.name', 'shifts.start_time', 'shifts.end_time', 'shifts.grace_minutes')
                ->first();

            $todaySession = DB::table('attendance_sessions as s')
                ->leftJoin('attendance_logs as tin', 'tin.id', '=', 's.time_in_log_id')
                ->leftJoin('attendance_logs as tout', 'tout.id', '=', 's.time_out_log_id')
                ->where('s.employee_id', $activeEmployee->id)
                ->where('s.work_date', $today)
                ->select(
                    's.id',
                    's.status',
                    's.work_date',
                    'tin.server_time as time_in',
                    'tout.server_time as time_out',
                )
                ->first();

            $monthAttendanceCount = DB::table('attendance_sessions')
                ->where('employee_id', $activeEmployee->id)
                ->whereBetween('work_date', [$monthStart, $monthEnd])
                ->count();

            $recentAttendance = DB::table('attendance_sessions as s')
                ->leftJoin('attendance_logs as tin', 'tin.id', '=', 's.time_in_log_id')
                ->leftJoin('attendance_logs as tout', 'tout.id', '=', 's.time_out_log_id')
                ->where('s.employee_id', $activeEmployee->id)
                ->orderByDesc('s.work_date')
                ->limit(5)
                ->select(
                    's.work_date',
                    's.status',
                    'tin.server_time as time_in',
                    'tout.server_time as time_out',
                )
                ->get();

            $pendingRequestsCount = DB::table('requests')
                ->where('employee_id', $activeEmployee->id)
                ->where('status', 'pending')
                ->count();

            $totalRequestsCount = DB::table('requests')
                ->where('employee_id', $activeEmployee->id)
                ->count();

            $recentRequests = DB::table('requests')
                ->where('employee_id', $activeEmployee->id)
                ->orderByDesc('created_at')
                ->limit(5)
                ->select('type', 'date_from', 'date_to', 'hours', 'status', 'created_at')
                ->get();

            $leaveBalances = DB::table('leave_ledger as ll')
                ->join('leave_types as lt', 'lt.id', '=', 'll.leave_type_id')
                ->where('ll.employee_id', $activeEmployee->id)
                ->where('lt.is_active', true)
                ->groupBy('lt.id', 'lt.name', 'lt.code')
                ->orderBy('lt.name')
                ->selectRaw('lt.name, lt.code, SUM(ll.amount) as available_balance')
                ->get();

            $totalLeaveCredits = (float) $leaveBalances->sum('available_balance');

            $issuedPayslipsCount = DB::table('payslips')
                ->where('employee_id', $activeEmployee->id)
                ->whereNotNull('issued_at')
                ->count();

            $recentPayslips = DB::table('payslips as p')
                ->join('payroll_items as pi', 'pi.id', '=', 'p.payroll_item_id')
                ->join('payroll_runs as pr', 'pr.id', '=', 'pi.run_id')
                ->join('payroll_periods as pp', 'pp.id', '=', 'pr.period_id')
                ->where('p.employee_id', $activeEmployee->id)
                ->whereNotNull('p.issued_at')
                ->orderByDesc('p.issued_at')
                ->limit(2)
                ->select(
                    'p.public_id',
                    'p.issued_at',
                    'pp.date_from',
                    'pp.date_to',
                    'pp.pay_date',
                    'pr.run_type',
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

        $shiftLabel = $todayShift
            ? Carbon::createFromFormat('H:i:s', $todayShift->start_time)->format('g:i A').' – '.Carbon::createFromFormat('H:i:s', $todayShift->end_time)->format('g:i A')
            : null;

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

        $presentTodayCount = DB::table('attendance_sessions')
            ->where('company_id', $companyId)
            ->where('work_date', $today)
            ->distinct('employee_id')
            ->count('employee_id');

        $pendingRequestsCount = DB::table('requests')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->count();

        $openCorrectionsCount = DB::table('attendance_corrections')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->count();

        $pendingIdRequestsCount = DB::table('id_card_requests')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->count();

        $departmentsCount = DB::table('departments')
            ->where('company_id', $companyId)
            ->count();

        $recentEmployees = Employee::query()
            ->with(['department', 'position'])
            ->where('company_id', $companyId)
            ->latest('created_at')
            ->limit(6)
            ->get();

        $departmentBreakdown = DB::table('departments as d')
            ->leftJoin('employees as e', function ($join): void {
                $join->on('e.department_id', '=', 'd.id')
                    ->on('e.company_id', '=', 'd.company_id');
            })
            ->where('d.company_id', $companyId)
            ->groupBy('d.id', 'd.name')
            ->orderBy('d.name')
            ->selectRaw("d.name, COUNT(CASE WHEN e.status = 'active' THEN 1 END) as active_count, COUNT(CASE WHEN e.status = 'pending' THEN 1 END) as pending_count")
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
