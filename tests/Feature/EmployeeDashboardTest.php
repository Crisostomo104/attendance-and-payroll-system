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

        $department = Department::query()->create([
            'company_id' => $companyId,
            'name' => 'Engineering',
        ]);
        $position = Position::query()->create([
            'company_id' => $companyId,
            'department_id' => $department->getKey(),
            'name' => 'Software Engineer',
        ]);

        Employee::query()->create([
            'company_id' => $companyId,
            'employee_no' => 'PT-2001',
            'user_id' => $employeeUser->getKey(),
            'name' => 'Maria Clara',
            'birthdate' => '1996-05-10',
            'contact' => '09170001111',
            'address' => 'Manila',
            'department_id' => $department->getKey(),
            'position_id' => $position->getKey(),
            'employment_type' => 'regular',
            'hire_date' => '2025-01-15',
            'status' => 'pending',
            'created_by' => $hr->getKey(),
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

        $department = Department::query()->create([
            'company_id' => $companyId,
            'name' => 'Operations',
        ]);
        $position = Position::query()->create([
            'company_id' => $companyId,
            'department_id' => $department->getKey(),
            'name' => 'Payroll Specialist',
        ]);

        $employee = Employee::query()->create([
            'company_id' => $companyId,
            'employee_no' => 'PT-2002',
            'user_id' => $employeeUser->getKey(),
            'name' => 'Juan Dela Cruz',
            'birthdate' => '1994-08-20',
            'contact' => '09179998888',
            'address' => 'Quezon City',
            'department_id' => $department->getKey(),
            'position_id' => $position->getKey(),
            'employment_type' => 'regular',
            'hire_date' => '2024-03-01',
            'status' => 'active',
            'created_by' => $hr->getKey(),
            'activated_by' => $finance->getKey(),
        ]);

        $today = now('Asia/Manila')->toDateString();

        $shiftId = DB::table('shifts')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyId,
            'name' => 'Day Shift',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'crosses_midnight' => false,
            'grace_minutes' => 15,
            'break_minutes' => 60,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('employee_shifts')->insert([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyId,
            'employee_id' => $employee->getKey(),
            'shift_id' => $shiftId,
            'effective_from' => $today,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sessionId = DB::table('attendance_sessions')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyId,
            'employee_id' => $employee->getKey(),
            'shift_id' => $shiftId,
            'status' => 'OPEN',
            'work_date' => $today,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $timeInLogId = DB::table('attendance_logs')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyId,
            'session_id' => $sessionId,
            'employee_id' => $employee->getKey(),
            'type' => 'IN',
            'server_time' => $today.' 08:04:00',
            'source' => 'scanner',
            'created_at' => now(),
        ]);

        DB::table('attendance_sessions')
            ->where('id', $sessionId)
            ->update(['time_in_log_id' => $timeInLogId]);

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
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $leaveTypeId = DB::table('leave_types')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyId,
            'name' => 'Vacation Leave',
            'code' => 'VL',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('leave_ledger')->insert([
            'public_id' => (string) Str::ulid(),
            'company_id' => $companyId,
            'employee_id' => $employee->getKey(),
            'leave_type_id' => $leaveTypeId,
            'entry_type' => 'credit',
            'amount' => 10.0,
            'reason' => 'Annual leave grant',
            'created_by' => $hr->getKey(),
            'created_at' => now(),
        ]);

        $this->actingAs($employeeUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PT-2002')
            ->assertSee('Operations')
            ->assertSee('Payroll Specialist')
            ->assertSee('Day Shift')
            ->assertSee('Clocked in')
            ->assertSee('Vacation Leave')
            ->assertSee('10.0d');
    }

    private function createUserWithRole(string $role, string $companyId): User
    {
        $user = User::factory()->create(['company_id' => $companyId]);
        $user->assignRole($role);

        return $user;
    }
}
