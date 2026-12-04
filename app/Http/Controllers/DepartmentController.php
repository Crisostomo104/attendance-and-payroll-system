<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Services\AuditLogWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('create', Employee::class);

        $departments = Department::query()
            ->where('company_id', $request->user()->company_id)
            ->with(['positions' => fn ($query) => $query->withCount('employees')->orderBy('name')])
            ->withCount('employees')
            ->orderBy('name')
            ->get();

        return view('departments.index', compact('departments'));
    }

    public function store(Request $request, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        $actor = $request->user();
        $companyScope = $actor->company_id ?? '__unassigned_company__';
        $request->merge([
            'name' => Str::upper(trim((string) $request->input('name'))),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('departments', 'name')->where('company_scope', $companyScope),
            ],
        ]);

        $department = Department::query()->create([
            'company_id' => $actor->company_id,
            'name' => Str::upper(trim($validated['name'])),
        ]);

        $auditLogWriter->record(
            $actor,
            'department.created',
            $department,
            null,
            ['name' => $department->name],
        );

        return redirect()
            ->route('departments.index')
            ->with('status', "Department \"{$department->name}\" added.");
    }

    public function destroy(Request $request, Department $department, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        abort_unless((string) $department->company_id === (string) $request->user()->company_id, 403);

        if ($department->employees()->exists()) {
            return redirect()
                ->route('departments.index')
                ->withErrors(['department' => 'Cannot remove a department that still has assigned employees.']);
        }

        $oldName = $department->name;
        $department->positions()->delete();
        $department->delete();

        $auditLogWriter->record(
            $request->user(),
            'department.deleted',
            $department,
            ['name' => $oldName],
            null,
        );

        return redirect()
            ->route('departments.index')
            ->with('status', "Department \"{$oldName}\" removed.");
    }

    public function storePosition(Request $request, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        $actor = $request->user();
        $request->merge([
            'position_name' => Str::upper(trim((string) $request->input('position_name'))),
        ]);

        $validated = $request->validate([
            'department_public_id' => ['required', 'string', 'ulid'],
            'position_name' => ['required', 'string', 'max:100'],
        ]);

        $department = Department::query()
            ->where('company_id', $actor->company_id)
            ->where('public_id', $validated['department_public_id'])
            ->firstOrFail();

        $exists = Position::query()
            ->where('company_id', $actor->company_id)
            ->where('department_id', $department->getKey())
            ->where('name', $validated['position_name'])
            ->exists();

        if ($exists) {
            return redirect()
                ->route('departments.index')
                ->withErrors(['position_name' => "Position \"{$validated['position_name']}\" already exists in {$department->name}."]);
        }

        $position = Position::query()->create([
            'company_id' => $actor->company_id,
            'department_id' => $department->getKey(),
            'name' => $validated['position_name'],
        ]);

        $auditLogWriter->record(
            $actor,
            'position.created',
            $position,
            null,
            ['department' => $department->name, 'name' => $position->name],
        );

        return redirect()
            ->route('departments.index')
            ->with('status', "Position \"{$position->name}\" added under {$department->name}.");
    }

    public function destroyPosition(Request $request, Position $position, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $this->authorize('create', Employee::class);
        abort_unless((string) $position->company_id === (string) $request->user()->company_id, 403);

        if ($position->employees()->exists()) {
            return redirect()
                ->route('departments.index')
                ->withErrors(['position' => 'Cannot remove a position that still has assigned employees.']);
        }

        $oldName = $position->name;
        $position->delete();

        $auditLogWriter->record(
            $request->user(),
            'position.deleted',
            $position,
            ['name' => $oldName],
            null,
        );

        return redirect()
            ->route('departments.index')
            ->with('status', "Position \"{$oldName}\" removed.");
    }
}
