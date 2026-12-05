<?php

namespace App\Services;

use App\Enums\EmployeeStatus;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    public function __construct(private readonly AuditLogWriter $auditLogWriter) {}

    public function generateNextEmployeeNo(User $actor): string
    {
        $numbers = Employee::query()
            ->where('company_id', $actor->company_id)
            ->pluck('employee_no');

        $max = 1000;

        foreach ($numbers as $code) {
            if (preg_match('/(\d+)$/', (string) $code, $matches)) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return 'PT-'.($max + 1);
    }

    public function create(array $attributes, User $actor): Employee
    {
        return DB::transaction(function () use ($attributes, $actor): Employee {
            $departmentName = Str::squish((string) $attributes['department']);
            $positionName = Str::squish((string) $attributes['position']);

            $userId = $this->resolveEmployeeAccountId(
                $attributes['user_public_id'] ?? null,
                $actor
            );

            if ($userId === null && filled($attributes['account_email'] ?? null)) {
                $rawPassword = filled($attributes['account_password'] ?? null)
                    ? (string) $attributes['account_password']
                    : 'password123';

                $account = User::query()->create([
                    'company_id' => $actor->company_id,
                    'name' => trim((string) $attributes['name']),
                    'email' => Str::lower(trim((string) $attributes['account_email'])),
                    'password' => Hash::make($rawPassword),
                    'is_active' => true,
                ]);
                $account->forceFill(['must_change_password' => true])->save();
                $account->assignRole('employee');
                $userId = $account->getKey();
            }

            $employeeNo = filled($attributes['employee_no'] ?? null)
                ? trim((string) $attributes['employee_no'])
                : $this->generateNextEmployeeNo($actor);

            $employee = Employee::query()->create([
                ...Arr::except($attributes, ['department', 'position', 'user_public_id', 'account_email', 'account_password']),
                'employee_no' => $employeeNo,
                'company_id' => $actor->company_id,
                'user_id' => $userId,
                'department_name' => $departmentName,
                'department_public_id' => $this->organizationPublicId('department_name', 'department_public_id', $departmentName, $actor),
                'department_parent_id' => $this->organizationParentId($departmentName, $actor),
                'position_name' => $positionName,
                'position_public_id' => $this->organizationPublicId('position_name', 'position_public_id', $positionName, $actor),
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

            $departmentName = Str::squish((string) $attributes['department']);
            $positionName = Str::squish((string) $attributes['position']);

            $changes = Arr::except($attributes, ['department', 'position', 'user_public_id']);

            if (filled($attributes['user_public_id'] ?? null)) {
                $changes['user_id'] = $this->resolveEmployeeAccountId(
                    $attributes['user_public_id'],
                    $actor,
                    $employee
                );
            }

            $employee->fill([
                ...$changes,
                'department_name' => $departmentName,
                'department_public_id' => $this->organizationPublicId(
                    'department_name',
                    'department_public_id',
                    $departmentName,
                    $actor,
                    $employee
                ),
                'position_name' => $positionName,
                'position_public_id' => $this->organizationPublicId(
                    'position_name',
                    'position_public_id',
                    $positionName,
                    $actor,
                    $employee
                ),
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

    private function organizationPublicId(
        string $nameColumn,
        string $publicIdColumn,
        string $name,
        User $actor,
        ?Employee $employee = null,
    ): string {
        $existing = Employee::query()
            ->where('company_id', $actor->company_id)
            ->where($nameColumn, $name)
            ->when(
                $employee !== null,
                fn ($query) => $query->where('id', '!=', $employee->getKey())
            )
            ->whereNotNull($publicIdColumn)
            ->value($publicIdColumn);

        return $existing !== null ? (string) $existing : (string) Str::ulid();
    }

    private function organizationParentId(string $departmentName, User $actor): ?string
    {
        $parent = Employee::query()
            ->where('company_id', $actor->company_id)
            ->where('department_name', $departmentName)
            ->whereNotNull('department_parent_id')
            ->value('department_parent_id');

        return $parent !== null ? (string) $parent : null;
    }

    private function resolveEmployeeAccountId(mixed $publicId, User $actor, ?Employee $employee = null): ?int
    {
        if ($publicId === null || $publicId === '') {
            return null;
        }

        if (! is_string($publicId) || ! Str::isUlid($publicId)) {
            throw ValidationException::withMessages([
                'user_public_id' => 'Choose a valid Employee account.',
            ]);
        }

        $account = User::query()
            ->where('public_id', $publicId)
            ->where('company_id', $actor->company_id)
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->where('name', 'employee')
                ->where('guard_name', 'web'))
            ->lockForUpdate()
            ->first();

        if (! $account) {
            throw ValidationException::withMessages([
                'user_public_id' => 'Choose an active Employee account from your company.',
            ]);
        }

        if ($employee?->user_id !== null
            && (string) $employee->user_id !== (string) $account->getKey()) {
            throw ValidationException::withMessages([
                'user_public_id' => 'An employee account cannot be replaced after it has been linked.',
            ]);
        }

        $linkedEmployee = Employee::query()
            ->where('user_id', $account->getKey())
            ->when(
                $employee !== null,
                fn ($query) => $query->where('id', '!=', $employee->getKey())
            )
            ->exists();

        if ($linkedEmployee) {
            throw ValidationException::withMessages([
                'user_public_id' => 'This Employee account is already linked to another profile.',
            ]);
        }

        return (int) $account->getKey();
    }

    private function auditSnapshot(Employee $employee): array
    {
        return [
            'employee_no' => $employee->employee_no,
            'user_id' => $employee->user_id,
            'name' => $employee->name,
            'birthdate' => '[redacted]',
            'contact' => '[redacted]',
            'address' => '[redacted]',
            'department_name' => $employee->department_name,
            'position_name' => $employee->position_name,
            'employment_type' => $employee->employment_type,
            'hire_date' => $employee->hire_date?->format('Y-m-d'),
            'status' => $employee->status->value,
        ];
    }
}
