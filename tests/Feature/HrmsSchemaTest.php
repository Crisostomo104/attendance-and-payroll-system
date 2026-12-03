<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HrmsSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_hrms_business_tables_exist_and_unverified_payroll_rates_are_not_seeded(): void
    {
        foreach ([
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
            'requests',
            'request_approvals',
            'leave_types',
            'leave_balances',
            'leave_ledger',
            'holidays',
            'statutory_tables',
            'statutory_rows',
            'pay_rules',
            'payroll_periods',
            'payroll_runs',
            'payroll_items',
            'payroll_item_lines',
            'payslips',
            'adjustments',
            'approvals',
            'exception_flags',
            'email_logs',
            'settings',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} table to exist.");
        }

        $this->assertTrue(Schema::hasColumns('attendance_sessions', ['open_employee_id']));
        $this->assertSame(0, DB::table('statutory_tables')->count());
        $this->assertSame(0, DB::table('pay_rules')->count());
    }
}
