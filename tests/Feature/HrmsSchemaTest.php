<?php

namespace Tests\Feature;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HrmsSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_hrms_business_tables_exist_and_legacy_tables_are_removed(): void
    {
        foreach ([
            'employees',
            'attendance',
            'requests',
            'payroll',
            'users',
            'permissions',
            'roles',
            'model_has_permissions',
            'model_has_roles',
            'role_has_permissions',
            'audit_logs',
            'audit_log_heads',
            'id_card_requests',
            'holidays',
            'settings',
            'migrations',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} table to exist.");
        }

        foreach ([
            'departments',
            'positions',
            'employee_documents',
            'salary_structures',
            'bank_accounts',
            'shifts',
            'employee_shifts',
            'qr_tokens',
            'scanner_stations',
            'scan_attempts',
            'attendance_sessions',
            'attendance_logs',
            'attendance_corrections',
            'leave_types',
            'leave_ledger',
            'approvals',
            'payroll_periods',
            'payroll_runs',
            'payroll_items',
            'payroll_item_lines',
            'payslips',
            'adjustments',
            'statutory_tables',
            'statutory_rows',
            'pay_rules',
            'exception_flags',
            'email_logs',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Did not expect {$table} table in the consolidated schema.");
        }

        $this->assertTrue(Schema::hasColumn('attendance', 'open_employee_id'));
    }

    public function test_employees_table_has_consolidated_profile_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('employees', [
            'department_name',
            'department_public_id',
            'department_parent_id',
            'position_name',
            'position_public_id',
            'shift_id',
            'shift_name',
            'shift_start_time',
            'shift_end_time',
            'shift_grace_minutes',
            'shift_break_minutes',
            'shift_crosses_midnight',
            'shift_is_active',
            'shift_effective_from',
            'shift_effective_to',
            'bank_name',
            'account_name',
            'account_no',
            'bank_status',
            'usable_from',
            'basic_rate',
            'pay_basis',
            'allowances',
            'salary_effective_from',
            'salary_status',
            'id_type',
            'id_path',
            'id_mime',
            'id_size',
            'id_uploaded_by',
            'qr_token_hash',
            'qr_status',
            'qr_issued_at',
            'qr_revoked_at',
            'qr_revoked_by',
            'qr_reason',
        ]));
    }

    public function test_attendance_table_has_consolidated_scan_and_correction_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('attendance', [
            'public_id',
            'company_id',
            'employee_id',
            'work_date',
            'shift_name',
            'status',
            'time_in_at',
            'time_in_source',
            'time_out_at',
            'time_out_source',
            'scan_token_hash',
            'scan_result',
            'scan_server_time',
            'correction_field',
            'correction_new',
            'correction_reason_code',
            'correction_reason',
            'correction_status',
            'correction_applied_at',
            'open_employee_id',
        ]));
    }

    public function test_requests_and_payroll_tables_have_consolidated_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('requests', [
            'type',
            'employee_id',
            'filed_by',
            'date_from',
            'date_to',
            'hours',
            'reason',
            'status',
            'approval_log',
            'leave_type_name',
            'leave_type_code',
            'leave_type_is_active',
            'leave_balance_amount',
            'leave_entry_type',
            'leave_entry_reason',
            'leave_created_by',
        ]));

        $this->assertTrue(Schema::hasColumns('payroll', [
            'employee_id',
            'period_type',
            'month_year',
            'date_from',
            'date_to',
            'pay_date',
            'run_type',
            'run_status',
            'gross_amount',
            'net_amount',
            'payslip_no',
            'payslip_public_id',
            'issued_at',
            'email_status',
        ]));
    }

    public function test_consolidated_schema_migration_can_be_rolled_back_and_reapplied(): void
    {
        $migration = require database_path('migrations/2026_12_06_000000_create_paytrust_consolidated_schema.php');

        $this->assertInstanceOf(Migration::class, $migration);

        $migration->down();

        $migration->up();

        foreach (['employees', 'attendance', 'requests', 'payroll'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} to be restored after re-applying the migration.");
        }

        $this->assertTrue(Schema::hasColumn('attendance', 'open_employee_id'));
        $this->assertFalse(Schema::hasTable('attendance_sessions'));
    }
}
