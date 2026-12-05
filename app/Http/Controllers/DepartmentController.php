<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AuditLogWriter;
use App\Support\OrganizationDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Departments and positions are derived from the consolidated employees
 * table. The routes are kept for backwards compatibility; values that are not
 * yet assigned to an employee are held in the session directory.
 */
class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('create', Employee::class);

        $departments = OrganizationDirectory::departments($request->user()->company_id);

        return view('departments.index', compact('departments'));
    }

    public function store(Request $request, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        $actor = $request->user();
        $companyId = $actor->company_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $name = Str::upper(Str::squish($validated['name']));

        if (OrganizationDirectory::hasDepartment($companyId, $name)) {
            return redirect()
                ->route('departments.index')
                ->withErrors(['name' => "Department \"{$name}\" already exists."]);
        }

        $department = OrganizationDirectory::addDepartment($companyId, $name);

        $auditLogWriter->record(
            $actor,
            'department.created',
            $this->auditSubject($actor, $department->public_id),
            null,
            ['name' => $department->name],
        );

        return redirect()
            ->route('departments.index')
            ->with('status', "Department \"{$department->name}\" added.");
    }

    public function destroy(Request $request, string $department, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        $actor = $request->user();
        $record = OrganizationDirectory::findDepartment($actor->company_id, $department);

        abort_if($record === null, 404);

        if ($record->employees_count > 0) {
            return redirect()
                ->route('departments.index')
                ->withErrors(['department' => 'Cannot remove a department that still has assigned employees.']);
        }

        $oldName = $record->name;
        OrganizationDirectory::removeDepartment($actor->company_id, $department);

        $auditLogWriter->record(
            $actor,
            'department.deleted',
            $this->auditSubject($actor, $department),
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
        $companyId = $actor->company_id;

        $validated = $request->validate([
            'department_public_id' => ['required', 'string', 'ulid'],
            'position_name' => ['required', 'string', 'max:100'],
        ]);

        $department = OrganizationDirectory::findDepartment($companyId, $validated['department_public_id']);

        abort_if($department === null, 404);

        $name = Str::upper(Str::squish($validated['position_name']));

        if (OrganizationDirectory::hasPosition($companyId, $department->name, $name)) {
            return redirect()
                ->route('departments.index')
                ->withErrors(['position_name' => "Position \"{$name}\" already exists in {$department->name}."]);
        }

        $position = OrganizationDirectory::addPosition($companyId, $department->name, $name);

        $auditLogWriter->record(
            $actor,
            'position.created',
            $this->auditSubject($actor, $position->public_id),
            null,
            ['department' => $department->name, 'name' => $position->name],
        );

        return redirect()
            ->route('departments.index')
            ->with('status', "Position \"{$position->name}\" added under {$department->name}.");
    }

    public function destroyPosition(Request $request, string $position, AuditLogWriter $auditLogWriter): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        $actor = $request->user();
        $record = OrganizationDirectory::findPosition($actor->company_id, $position);

        abort_if($record === null, 404);

        if ($record->employees_count > 0) {
            return redirect()
                ->route('departments.index')
                ->withErrors(['position' => 'Cannot remove a position that still has assigned employees.']);
        }

        $oldName = $record->name;
        OrganizationDirectory::removePosition($actor->company_id, $position);

        $auditLogWriter->record(
            $actor,
            'position.deleted',
            $this->auditSubject($actor, $position),
            ['name' => $oldName],
            null,
        );

        return redirect()
            ->route('departments.index')
            ->with('status', "Position \"{$oldName}\" removed.");
    }

    /**
     * AuditLogWriter needs an Eloquent subject. An unsaved Employee is used as
     * a lightweight subject so the removed Department/Position models are not
     * loaded while the hash chain behaviour is preserved.
     */
    private function auditSubject($actor, string $publicId): Employee
    {
        $subject = new Employee;
        $subject->company_id = $actor->company_id;
        $subject->public_id = $publicId;

        return $subject;
    }
}
