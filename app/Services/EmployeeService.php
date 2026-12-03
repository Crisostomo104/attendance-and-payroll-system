<?php

namespace App\Services;

use App\Enums\EmployeeStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    public function __construct(private readonly AuditLogWriter $auditLogWriter) {}

    public function create(array $attributes, User $actor): Employee
    {
        return DB::transaction(function () use ($attributes, $actor): Employee {
            [$department, $position] = $this->resolvePosition(
                $actor,
                $attributes['department'],
                $attributes['position']
            );

            $employee = Employee::query()->create([
                ...Arr::except($attributes, ['department', 'position']),
                'company_id' => $actor->company_id,
                'department_id' => $department->getKey(),
                'position_id' => $position->getKey(),
                'status' => EmployeeStatus::Pending,
                'created_by' => $actor->getKey(),
            ]);

            $this->auditLogWriter->record(
                $actor,
                'employee.created',
                $employee,
                null,
                $this->auditSnapshot($employee),
            );

            return $employee;
        });
    }

    public function update(Employee $employee, array $attributes, User $actor): Employee
    {
        return DB::transaction(function () use ($employee, $attributes, $actor): Employee {
            $oldValues = $this->auditSnapshot($employee);
            [$department, $position] = $this->resolvePosition(
                $actor,
                $attributes['department'],
                $attributes['position']
            );

            $employee->fill([
                ...Arr::except($attributes, ['department', 'position']),
                'department_id' => $department->getKey(),
                'position_id' => $position->getKey(),
            ]);
            $employee->save();

            $this->auditLogWriter->record(
                $actor,
                'employee.updated',
                $employee,
                $oldValues,
                $this->auditSnapshot($employee),
            );

            return $employee;
        });
    }

    public function activate(Employee $employee, User $actor): Employee
    {
        return DB::transaction(function () use ($employee, $actor): Employee {
            $employee = Employee::query()
                ->whereKey($employee->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((string) $employee->company_id !== (string) $actor->company_id) {
                throw new AuthorizationException('The employee profile is outside the approver company.');
            }

            if ((string) $employee->created_by === (string) $actor->getKey()) {
                throw new AuthorizationException('A user cannot activate an employee they created.');
            }

            if ($employee->status !== EmployeeStatus::Pending) {
                throw ValidationException::withMessages([
                    'employee' => 'Only pending employee records can be activated.',
                ]);
            }

            Gate::forUser($actor)->authorize('activate', $employee);

            $oldValues = $this->auditSnapshot($employee);
            $updated = Employee::query()
                ->whereKey($employee->getKey())
                ->where('status', EmployeeStatus::Pending->value)
                ->update([
                    'status' => EmployeeStatus::Active->value,
                    'activated_by' => $actor->getKey(),
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'employee' => 'Only pending employee records can be activated.',
                ]);
            }

            $employee->refresh();

            $this->auditLogWriter->record(
                $actor,
                'employee.activated',
                $employee,
                $oldValues,
                $this->auditSnapshot($employee),
            );

            return $employee;
        });
    }

    private function resolvePosition(User $actor, string $departmentName, string $positionName): array
    {
        $departmentName = Str::squish($departmentName);
        $positionName = Str::squish($positionName);

        $department = Department::query()->firstOrCreate([
            'company_id' => $actor->company_id,
            'name' => $departmentName,
        ]);

        $position = Position::query()->firstOrCreate([
            'company_id' => $actor->company_id,
            'department_id' => $department->getKey(),
            'name' => $positionName,
        ]);

        return [$department, $position];
    }

    private function auditSnapshot(Employee $employee): array
    {
        return [
            'employee_no' => $employee->employee_no,
            'name' => $employee->name,
            'birthdate' => '[redacted]',
            'contact' => '[redacted]',
            'address' => '[redacted]',
            'department_id' => $employee->department_id,
            'position_id' => $employee->position_id,
            'employment_type' => $employee->employment_type,
            'hire_date' => $employee->hire_date?->format('Y-m-d'),
            'status' => $employee->status->value,
        ];
    }
}
