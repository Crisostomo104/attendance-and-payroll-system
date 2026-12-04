<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);

        $search = trim((string) $request->query('search', ''));

        $query = Employee::query()
            ->with(['department', 'position'])
            ->where('company_id', $request->user()->company_id);

        if (! $request->user()->can('viewAll', Employee::class)) {
            $query->where('status', 'pending')
                ->where('created_by', '!=', $request->user()->getKey());
        }

        $employees = $query
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('employee_no', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhereHas('department', fn ($departmentQuery) => $departmentQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('employee_no')
            ->paginate(15)
            ->withQueryString();

        return view('employees.index', compact('employees', 'search'));
    }

    public function create(Request $request, EmployeeService $employeeService): View
    {
        $this->authorize('create', Employee::class);

        $departments = Department::query()
            ->where('company_id', $request->user()->company_id)
            ->with(['positions' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('employees.form', [
            'employee' => new Employee,
            'employeeAccounts' => $this->employeeAccounts($request->user()),
            'departments' => $departments,
            'suggestedEmployeeNo' => $employeeService->generateNextEmployeeNo($request->user()),
            'isEditing' => false,
        ]);
    }

    public function store(
        StoreUpdateEmployeeRequest $request,
        EmployeeService $employeeService,
    ): RedirectResponse {
        $employeeService->create($request->validated(), $request->user());

        return redirect()
            ->route('employees.index')
            ->with('status', 'Employee profile created and is pending Finance activation.');
    }

    public function edit(Request $request, Employee $employee): View
    {
        $this->authorize('update', $employee);

        $employee->load(['department', 'position', 'user']);
        $departments = Department::query()
            ->where('company_id', $request->user()->company_id)
            ->with(['positions' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('employees.form', [
            'employee' => $employee,
            'employeeAccounts' => $this->employeeAccounts($request->user(), $employee),
            'departments' => $departments,
            'suggestedEmployeeNo' => $employee->employee_no,
            'isEditing' => true,
        ]);
    }

    public function ownProfile(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole('employee'), 403);

        $employee = Employee::query()
            ->with(['department', 'position'])
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->getKey())
            ->first();

        if ($employee) {
            $this->authorize('view', $employee);
        }

        return view('employees.self-profile', compact('employee'));
    }

    public function update(
        StoreUpdateEmployeeRequest $request,
        Employee $employee,
        EmployeeService $employeeService,
    ): RedirectResponse {
        $employeeService->update($employee, $request->validated(), $request->user());

        return redirect()
            ->route('employees.index')
            ->with('status', 'Employee profile updated.');
    }

    public function activate(Request $request, Employee $employee, EmployeeService $employeeService): RedirectResponse
    {
        $this->authorize('activate', $employee);
        $employeeService->activate($employee, $request->user());

        return redirect()
            ->route('employees.index')
            ->with('status', 'Employee profile activated.');
    }

    private function employeeAccounts(User $actor, ?Employee $employee = null): Collection
    {
        return User::query()
            ->where('company_id', $actor->company_id)
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->where('name', 'employee')
                ->where('guard_name', 'web'))
            ->where(function ($query) use ($employee): void {
                $query->whereDoesntHave('employee');

                if ($employee?->user_id !== null) {
                    $query->orWhere('id', $employee->user_id);
                }
            })
            ->orderBy('name')
            ->get(['public_id', 'name', 'email']);
    }
}
