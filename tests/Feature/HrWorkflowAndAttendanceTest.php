<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class HrWorkflowAndAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_can_create_employee_with_auto_number_and_login_account(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $companyId = (string) Str::ulid();
        $hr = $this->userWithRole('hr_officer', $companyId);

        $this->actingAs($hr)
            ->post(route('employees.store'), [
                'account_email' => 'juan.dev@example.test',
                'last_name' => 'SAN PEDRO',
                'first_name' => 'KALUNGSOD',
                'middle_name' => 'D',
                'suffix' => 'SR.',
                'birthdate' => '1997-04-12',
                'contact' => '09171239999',
                'department' => 'ENGINEERING',
                'position' => 'BACKEND ENGINEER',
                'employment_type' => 'regular',
                'hire_date' => '2026-12-01',
            ])
            ->assertRedirect(route('employees.index'));

        $employee = Employee::query()->where('company_id', $companyId)->firstOrFail();
        $this->assertSame('SAN PEDRO, KALUNGSOD D. SR.', $employee->name);
        $this->assertSame('PT-1001', $employee->employee_no);
        $this->assertNotNull($employee->user_id);
        $this->assertSame('ENGINEERING', $employee->department_name);
        $this->assertSame('BACKEND ENGINEER', $employee->position_name);

        $createdUser = User::query()->findOrFail($employee->user_id);
        $this->assertSame('juan.dev@example.test', $createdUser->email);
        $this->assertTrue(Hash::check('password123', $createdUser->password));
        $this->assertTrue($createdUser->hasRole('employee'));
        $this->assertTrue($createdUser->must_change_password);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->getKey(),
            'department_name' => 'ENGINEERING',
            'position_name' => 'BACKEND ENGINEER',
        ]);
    }

    public function test_hr_can_issue_qr_scan_in_and_out_and_only_edit_missing_timeout(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $companyId = (string) Str::ulid();
        $hr = $this->userWithRole('hr_officer', $companyId);
        $finance = $this->userWithRole('finance_approver', $companyId);

        $this->actingAs($hr)->post(route('employees.store'), [
            'name' => 'Maria Scanner',
            'birthdate' => '1995-03-20',
            'contact' => '09170002222',
            'department' => 'OPERATIONS',
            'position' => 'Coordinator',
            'employment_type' => 'regular',
            'hire_date' => '2026-01-10',
        ]);

        $employee = Employee::query()->where('company_id', $companyId)->firstOrFail();
        $this->actingAs($finance)->post(route('employees.activate', $employee));

        // Issue QR code
        $response = $this->actingAs($hr)->post(route('employees.qr.issue', $employee));
        $response->assertRedirect(route('employees.qr.show', $employee));
        $plainToken = session('issued_qr_token');
        $this->assertIsString($plainToken);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->getKey(),
            'qr_token_hash' => hash('sha256', $plainToken),
            'qr_status' => 'active',
        ]);

        // Scan IN at kiosk
        $this->actingAs($hr)
            ->postJson(route('kiosk.scan'), ['token' => $plainToken])
            ->assertOk()
            ->assertJsonPath('result', 'IN');

        $attendance = DB::table('attendance')->where('employee_id', $employee->getKey())->first();
        $this->assertNotNull($attendance);
        $this->assertSame('OPEN', $attendance->status);
        $this->assertNull($attendance->time_out_at);
        $this->assertNotNull($attendance->time_in_at);

        // Immediate rescan hits cooldown (DUPLICATE)
        $this->actingAs($hr)
            ->postJson(route('kiosk.scan'), ['token' => $plainToken])
            ->assertOk()
            ->assertJsonPath('result', 'DUPLICATE');

        // HR fills in missing time-out
        $this->actingAs($hr)
            ->post(route('attendance.missing-timeout', $attendance->public_id), [
                'time_out' => '23:55',
                'reason' => 'Employee forgot to scan out before leaving',
            ])
            ->assertSessionHas('status');

        $closedAttendance = DB::table('attendance')->where('id', $attendance->id)->first();
        $this->assertSame('CORRECTED', $closedAttendance->status);
        $this->assertNotNull($closedAttendance->time_out_at);
        $this->assertSame('time_out', $closedAttendance->correction_field);
        $this->assertSame('missing_timeout', $closedAttendance->correction_reason_code);
        $this->assertSame('applied', $closedAttendance->correction_status);
        $this->assertNotNull($closedAttendance->correction_applied_at);

        // Attempting to edit time-out again when already recorded is rejected
        $this->actingAs($hr)
            ->post(route('attendance.missing-timeout', $attendance->public_id), [
                'time_out' => '23:59',
                'reason' => 'Trying to overwrite',
            ])
            ->assertSessionHasErrors('time_out');
    }

    private function userWithRole(string $role, string $companyId): User
    {
        $user = User::factory()->create(['company_id' => $companyId]);
        $user->assignRole($role);

        return $user;
    }
}
