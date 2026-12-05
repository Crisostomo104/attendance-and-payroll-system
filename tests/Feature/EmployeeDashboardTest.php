<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmployeeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_unlinked_employee_sees_linking_notice_on_dashboard(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['company_id' => (string) Str::ulid()]);
        $user->assignRole('employee');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Employee dashboard')
            ->assertSee('dashboard-theme--employee', false)
            ->assertSee('Your account is not linked to an employee profile yet');
    }

    public function test_pending_employee_does_not_see_profile_details_until_activated(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $companyId = (string) Str::ulid();
        $hr = $this->createUserWithRole('hr_officer', $companyId);
        $employeeUser = $this->createUserWithRole('employee', $companyId);

        $employee = Employee::query()->create([
            'company_id' => $companyId,
            'employee_no' => 'PT-2001',
            'user_id' => $employeeUser->getKey(),
            'name' => 'Maria Clara',
            'birthdate' => '1996-05-10',
            'contact' => '09170001111',
            'address' => 'Manila',
            'employment_type' => 'regular',
            'hire_date' => '2025-01-15',
            'status' => 'pending',
            'created_by' => $hr->getKey(),
        ]);

        DB::table('employees')->where('id', $employee->getKey())->update([
            'department_name' => 'Engineering',
            'position_name' => 'Software Engineer',
        ]);

        $this->actingAs($employeeUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your employee profile is awaiting Finance activation')
            ->assertDontSee('PT-2001')
            ->assertDontSee('Software Engineer');
    }

    public function test_active_employee_sees_linked_profile_attendance_requests_and_leave_summary(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $companyId = (string) Str::ulid();
        $hr = $this->createUserWithRole('hr_officer', $companyId);
        $finance = $this->createUserWithRole('finance_approver', $companyId);
        $employeeUser = $this->createUserWithRole('employee', $companyId);

        $employee = Employee::query()->create([
            'company_id' => $companyId,
            'employee_no' => 'PT-2002',
            'user_id' => $employeeUser->getKey(),
            'name' => 'Juan Dela Cruz',
            'birthdate' => '1994-08-20',
            'contact' => '09179998888',
            'address' => 'Quezon City',
            'employment_type' => 'regular',
            'hire_date' => '2024-03-01',
            'status' => 'active',
            'created_by' => $hr->getKey(),
            'activated_by' => $finance->getKey(),
        ]);

        $today = now('Asia/Manila')->toDateString();

        DB::table('employees')->where('id', $employee->getKey())->update([
            'department_name' => 'Operations',
            'position_name' => 'Payroll Specialist',
            'shift_id' => (string) Str::ulid(),
            'shift_name' => 'Day Shift',
            'shift_start_time' => '08:00:00',
            'shift_end_time' => '17:00:00',
            'shift_grace_minutes' => 15,
            'shift_break_minutes' => 60,
            'shift_crosses_midnight' => false,
            'shift_is_active' => true,
            'shift_effective_from' => $today,
        ]);

        DB::table('attendance')->insert([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyId,
            'employee_id' => $employee->getKey(),
            'work_date' => $today,
            'shift_name' => 'Day Shift',
            'status' => 'OPEN',
            'time_in_at' => $today.' 08:04:00',
            'time_in_source' => 'scanner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('requests')->insert([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyId,
            'type' => 'vacation_leave',
            'employee_id' => $employee->getKey(),
            'filed_by' => $employeeUser->getKey(),
            'date_from' => $today,
            'date_to' => $today,
            'hours' => 8.0,
            'status' => 'pending',
            'leave_type_name' => 'Vacation Leave',
            'leave_type_code' => 'VL',
            'leave_type_is_active' => true,
            'leave_balance_amount' => 10.0,
            'leave_entry_type' => 'credit',
            'leave_entry_reason' => 'Annual leave grant',
            'leave_created_by' => $hr->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($employeeUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PT-2002')
            ->assertSee('Operations')
            ->assertSee('Payroll Specialist')
            ->assertSee('Clocked in')
            ->assertSee('Latest & current payslips')
            ->assertSee('10.0d');
    }

    private function createUserWithRole(string $role, string $companyId): User
    {
        $user = User::factory()->create(['company_id' => $companyId]);
        $user->assignRole($role);

        return $user;
    }
}
