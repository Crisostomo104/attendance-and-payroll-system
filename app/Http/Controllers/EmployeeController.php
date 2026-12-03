<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUpdateEmployeeRequest;
use App\Models\Employee;
use App\Services\EmployeeService;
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

    public function create(): View
    {
        $this->authorize('create', Employee::class);

        return view('employees.form', [
            'employee' => new Employee,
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

    public function edit(Employee $employee): View
    {
        $this->authorize('update', $employee);

        $employee->load(['department', 'position']);

        return view('employees.form', [
            'employee' => $employee,
            'isEditing' => true,
        ]);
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
}
