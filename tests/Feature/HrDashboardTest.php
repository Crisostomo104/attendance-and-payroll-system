<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class HrDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_officer_sees_empty_state_when_company_has_no_employees(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $hr = $this->createUserWithRole('hr_officer', (string) Str::ulid());

        $this->actingAs($hr)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('HR Officer dashboard')
            ->assertSee('dashboard-theme--hr_officer', false)
            ->assertSee('No employee profiles yet')
            ->assertSee('No pending requests');
    }

    public function test_hr_officer_sees_company_scoped_workforce_metrics_and_recent_profiles(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $companyA = (string) Str::ulid();
        $companyB = (string) Str::ulid();

        $hr = $this->createUserWithRole('hr_officer', $companyA);
        $finance = $this->createUserWithRole('finance_approver', $companyA);
        $linkedEmployeeUser = $this->createUserWithRole('employee', $companyA);
        $this->createUserWithRole('employee', $companyA); // unlinked employee account

        $dept = Department::query()->create(['company_id' => $companyA, 'name' => 'People Ops']);
        $pos = Position::query()->create([
            'company_id' => $companyA,
            'department_id' => $dept->getKey(),
            'name' => 'HR Specialist',
        ]);

        $activeEmp = Employee::query()->create([
            'company_id' => $companyA,
            'employee_no' => 'PT-3001',
            'user_id' => $linkedEmployeeUser->getKey(),
            'name' => 'Ana Reyes',
            'birthdate' => '1995-02-14',
            'contact' => '09171112222',
            'address' => 'Makati',
            'department_id' => $dept->getKey(),
            'position_id' => $pos->getKey(),
            'employment_type' => 'regular',
            'hire_date' => '2024-05-01',
            'status' => 'active',
            'created_by' => $hr->getKey(),
            'activated_by' => $finance->getKey(),
        ]);

        Employee::query()->create([
            'company_id' => $companyA,
            'employee_no' => 'PT-3002',
            'name' => 'Marco Cruz',
            'birthdate' => '1997-07-07',
            'contact' => '09173334444',
            'address' => 'Pasig',
            'department_id' => $dept->getKey(),
            'position_id' => $pos->getKey(),
            'employment_type' => 'probationary',
            'hire_date' => '2026-11-01',
            'status' => 'pending',
            'created_by' => $hr->getKey(),
        ]);

        $otherDept = Department::query()->create(['company_id' => $companyB, 'name' => 'Other Co Dept']);
        $otherPos = Position::query()->create([
            'company_id' => $companyB,
            'department_id' => $otherDept->getKey(),
            'name' => 'Other Role',
        ]);

        Employee::query()->create([
            'company_id' => $companyB,
            'employee_no' => 'PT-9999',
            'name' => 'Hidden External',
            'birthdate' => '1990-01-01',
            'contact' => '09175556666',
            'address' => 'Cebu',
            'department_id' => $otherDept->getKey(),
            'position_id' => $otherPos->getKey(),
            'employment_type' => 'regular',
            'hire_date' => '2023-01-01',
            'status' => 'active',
            'created_by' => $hr->getKey(),
        ]);

        DB::table('requests')->insert([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyA,
            'type' => 'sick_leave',
            'employee_id' => $activeEmp->getKey(),
            'filed_by' => $linkedEmployeeUser->getKey(),
            'date_from' => now('Asia/Manila')->toDateString(),
            'hours' => 8.0,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($hr)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ana Reyes')
            ->assertSee('Marco Cruz')
            ->assertSee('People Ops')
            ->assertSee('Sick Leave')
            ->assertSee('1 account(s)')
            ->assertDontSee('Hidden External')
            ->assertDontSee('PT-9999');
    }

    private function createUserWithRole(string $role, string $companyId): User
    {
        $user = User::factory()->create(['company_id' => $companyId]);
        $user->assignRole($role);

        return $user;
    }
}
