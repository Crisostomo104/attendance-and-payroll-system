<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Services\EmployeeService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_can_create_and_update_employee_profiles_with_redacted_audit_values(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hr = $this->userWithRole('hr_manager');
        $input = [
            ...$this->employeeInput(),
            'status' => 'active',
            'company_id' => (string) Str::ulid(),
        ];

        $this->actingAs($hr)
            ->post(route('employees.store'), $input)
            ->assertRedirect(route('employees.index'))
            ->assertSessionHas('status');

        $employee = Employee::query()->with(['department', 'position'])->firstOrFail();

        $this->assertSame('pending', $employee->status->value);
        $this->assertSame('Operations', $employee->department->name);
        $this->assertSame('Coordinator', $employee->position->name);
        $this->assertSame((string) $hr->getKey(), (string) $employee->created_by);
        $this->assertSame($hr->company_id, $employee->company_id);
        $this->assertNull($employee->user_id);

        $this->actingAs($hr)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('PT-1001')
            ->assertSee('Jordan Lee')
            ->assertDontSee('09171234567')
            ->assertDontSee('44 Sample Street');

        $this->actingAs($hr)
            ->put(route('employees.update', $employee), [
                ...$this->employeeInput(),
                'name' => 'Jordan Lee Santos',
                'department' => 'People Operations',
                'position' => 'HR Coordinator',
            ])
            ->assertRedirect(route('employees.index'));

        $employee->refresh()->load(['department', 'position']);
        $this->assertSame('Jordan Lee Santos', $employee->name);
        $this->assertSame('People Operations', $employee->department->name);
        $this->assertSame('HR Coordinator', $employee->position->name);
        $this->assertSame(2, AuditLog::query()->count());
        $this->assertSame('[redacted]', AuditLog::query()->oldest('id')->firstOrFail()->new_values['contact']);
        $this->assertStringNotContainsString('09171234567', AuditLog::query()->firstOrFail()->toJson());

        $this->artisan('paytrust:audit:verify')
            ->expectsOutput('Audit chain verified: 2 entries.')
            ->assertExitCode(0);
    }

    public function test_finance_can_activate_another_users_pending_profile_but_cannot_edit_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hr = $this->userWithRole('hr_officer');
        $finance = $this->userWithRole('finance_approver');
        $finance->givePermissionTo('employees.create');

        $this->actingAs($hr)->post(route('employees.store'), $this->employeeInput())->assertRedirect();
        $employee = Employee::query()->firstOrFail();

        $this->actingAs($finance)
            ->get(route('employees.create'))
            ->assertForbidden();

        $this->actingAs($finance)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('PT-1001')
            ->assertSee('Activate employee')
            ->assertDontSee('09171234567');

        $this->actingAs($finance)
            ->get(route('employees.edit', $employee))
            ->assertForbidden();

        $this->actingAs($finance)
            ->post(route('employees.activate', $employee))
            ->assertRedirect(route('employees.index'));

        $employee->refresh();
        $this->assertSame('active', $employee->status->value);
        $this->assertSame((string) $finance->getKey(), (string) $employee->activated_by);
        $this->assertSame(2, AuditLog::query()->count());
    }

    public function test_hr_can_link_an_existing_employee_account_and_the_user_sees_only_their_activated_profile(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $companyId = (string) Str::ulid();
        $hr = $this->userWithRole('hr_officer', $companyId);
        $finance = $this->userWithRole('finance_approver', $companyId);
        $employeeUser = $this->userWithRole('employee', $companyId);

        $this->actingAs($hr)
            ->get(route('employees.create'))
            ->assertOk()
            ->assertSee($employeeUser->email);

        $this->actingAs($hr)
            ->post(route('employees.store'), [
                ...$this->employeeInput(),
                'user_public_id' => $employeeUser->public_id,
            ])
            ->assertRedirect(route('employees.index'));

        $employee = Employee::query()->firstOrFail();
        $this->assertSame((string) $employeeUser->getKey(), (string) $employee->user_id);

        $this->actingAs($employeeUser)
            ->get(route('employees.self-profile'))
            ->assertOk()
            ->assertSee('Profile awaiting activation')
            ->assertDontSee('Jordan Lee');

        $this->actingAs($finance)
            ->post(route('employees.activate', $employee))
            ->assertRedirect(route('employees.index'));

        $this->actingAs($employeeUser)
            ->get(route('employees.self-profile'))
            ->assertOk()
            ->assertSee('Jordan Lee')
            ->assertSee('PT-1001')
            ->assertSee('Sensitive identifiers, salary, and bank details are not shown here.')
            ->assertDontSee('Activate employee');

        $this->actingAs($employeeUser)
            ->get(route('employees.index'))
            ->assertForbidden();
    }

    public function test_hr_cannot_link_an_employee_account_from_another_company_or_a_non_employee_account(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $companyId = (string) Str::ulid();
        $hr = $this->userWithRole('hr_officer', $companyId);
        $otherCompanyEmployee = $this->userWithRole('employee', (string) Str::ulid());
        $hrAccount = $this->userWithRole('hr_officer', $companyId);

        foreach ([$otherCompanyEmployee, $hrAccount] as $account) {
            $this->actingAs($hr)
                ->from(route('employees.create'))
                ->post(route('employees.store'), [
                    ...$this->employeeInput(),
                    'user_public_id' => $account->public_id,
                ])
                ->assertSessionHasErrors('user_public_id');
        }

        $this->assertSame(0, Employee::query()->count());
    }

    public function test_an_employee_account_cannot_be_linked_to_multiple_profiles(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hr = $this->userWithRole('hr_officer');
        $employeeUser = $this->userWithRole('employee', $hr->company_id);

        $this->actingAs($hr)
            ->post(route('employees.store'), [
                ...$this->employeeInput(),
                'user_public_id' => $employeeUser->public_id,
            ])
            ->assertRedirect();

        $this->actingAs($hr)
            ->from(route('employees.create'))
            ->post(route('employees.store'), [
                ...$this->employeeInput(),
                'employee_no' => 'PT-1002',
                'user_public_id' => $employeeUser->public_id,
            ])
            ->assertSessionHasErrors('user_public_id');

        $this->assertSame(1, Employee::query()->count());
    }

    public function test_employee_records_are_company_scoped_and_unprivileged_roles_are_denied(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $companyA = (string) Str::ulid();
        $companyB = (string) Str::ulid();
        $hrA = $this->userWithRole('hr_officer', $companyA);
        $hrB = $this->userWithRole('hr_officer', $companyB);
        $employeeUser = $this->userWithRole('employee', $companyA);
        $systemAdmin = $this->userWithRole('system_admin', $companyA);
        $systemAdmin->givePermissionTo([
            'employees.viewAny',
            'employees.create',
            'employees.update',
            'employees.activate',
        ]);
        $systemAdmin->assignRole('hr_manager');

        $this->actingAs($hrA)->post(route('employees.store'), $this->employeeInput())->assertRedirect();

        $this->actingAs($hrB)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertDontSee('PT-1001')
            ->assertSee('No employee profiles yet');

        $employee = Employee::query()->firstOrFail();
        $this->actingAs($hrB)
            ->get(route('employees.edit', $employee))
            ->assertForbidden();

        $this->actingAs($employeeUser)
            ->get(route('employees.index'))
            ->assertForbidden();

        $this->actingAs($systemAdmin)
            ->get(route('employees.index'))
            ->assertForbidden();
    }

    public function test_finance_cannot_activate_a_profile_they_created(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $finance = $this->userWithRole('finance_approver');
        $department = Department::query()->create([
            'company_id' => $finance->company_id,
            'name' => 'Finance',
        ]);
        $position = Position::query()->create([
            'company_id' => $finance->company_id,
            'department_id' => $department->getKey(),
            'name' => 'Analyst',
        ]);

        $employee = Employee::query()->create([
            'company_id' => $finance->company_id,
            'employee_no' => 'PT-2002',
            'name' => 'Taylor Reed',
            'birthdate' => '1992-04-03',
            'contact' => '09170000000',
            'department_id' => $department->getKey(),
            'position_id' => $position->getKey(),
            'employment_type' => 'Regular',
            'hire_date' => '2025-01-15',
            'status' => 'pending',
            'created_by' => $finance->getKey(),
        ]);

        $this->actingAs($finance)
            ->post(route('employees.activate', $employee))
            ->assertForbidden();

        $this->assertSame('pending', $employee->fresh()->status->value);
    }

    public function test_activation_rechecks_the_current_status_before_writing_another_audit_entry(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hr = $this->userWithRole('hr_officer');
        $finance = $this->userWithRole('finance_approver');

        $this->actingAs($hr)->post(route('employees.store'), $this->employeeInput())->assertRedirect();
        $staleEmployee = Employee::query()->firstOrFail();
        $employeeService = app(EmployeeService::class);

        $employeeService->activate($staleEmployee, $finance);

        try {
            $employeeService->activate($staleEmployee, $finance);
            $this->fail('A second activation must be rejected after the employee is already active.');
        } catch (ValidationException) {
            $this->assertSame('active', $staleEmployee->fresh()->status->value);
            $this->assertSame(2, AuditLog::query()->count());
        }
    }

    public function test_employee_numbers_are_unique_within_a_company_not_across_companies(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hrA = $this->userWithRole('hr_officer', (string) Str::ulid());
        $hrB = $this->userWithRole('hr_officer', (string) Str::ulid());

        $this->actingAs($hrA)
            ->post(route('employees.store'), $this->employeeInput())
            ->assertRedirect();

        $this->actingAs($hrB)
            ->post(route('employees.store'), $this->employeeInput())
            ->assertRedirect();

        $this->assertSame(2, Employee::query()->where('employee_no', 'PT-1001')->count());

        $this->actingAs($hrA)
            ->from(route('employees.create'))
            ->post(route('employees.store'), $this->employeeInput())
            ->assertSessionHasErrors('employee_no');

        $this->assertSame(2, Employee::query()->where('employee_no', 'PT-1001')->count());
    }

    public function test_audit_entries_cannot_be_changed_directly_in_the_database(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hr = $this->userWithRole('hr_officer');
        $this->actingAs($hr)->post(route('employees.store'), $this->employeeInput())->assertRedirect();

        $this->expectException(QueryException::class);

        DB::table('audit_logs')->where('action', 'employee.created')->update([
            'action' => 'employee.modified',
        ]);
    }

    public function test_government_identifiers_are_encrypted_at_rest_and_hidden_from_serialization(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hr = $this->userWithRole('hr_officer');
        $this->actingAs($hr)
            ->post(route('employees.store'), $this->employeeInput())
            ->assertRedirect();

        $employee = Employee::query()->firstOrFail();
        $employee->forceFill([
            'tin' => '123-456-789',
            'sss' => '12-3456789-0',
            'philhealth' => '12-345678901-2',
            'pagibig' => '1234-5678-9012',
        ])->save();

        $employee = $employee->fresh();
        $this->assertSame('123-456-789', $employee->tin);
        $this->assertNotSame('123-456-789', DB::table('employees')->where('id', $employee->getKey())->value('tin'));
        $this->assertArrayNotHasKey('tin', $employee->toArray());
        $this->assertArrayNotHasKey('sss', $employee->toArray());
        $this->assertArrayNotHasKey('philhealth', $employee->toArray());
        $this->assertArrayNotHasKey('pagibig', $employee->toArray());
    }

    private function userWithRole(string $role, ?string $companyId = null): User
    {
        $user = User::factory()->create([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt('[]'),
            'two_factor_confirmed_at' => now(),
        ]);

        $user->forceFill(['company_id' => $companyId])->save();
        $user->assignRole($role);

        return $user;
    }

    private function employeeInput(): array
    {
        return [
            'employee_no' => 'PT-1001',
            'name' => 'Jordan Lee',
            'birthdate' => '1991-04-15',
            'contact' => '09171234567',
            'address' => '44 Sample Street',
            'department' => 'Operations',
            'position' => 'Coordinator',
            'employment_type' => 'Regular',
            'hire_date' => '2024-06-03',
        ];
    }
}
