<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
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
            'leave_types',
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
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected {$table} table to exist.");
        }

        foreach (['leave_balances', 'settings', 'cache', 'cache_locks', 'sessions'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Did not expect {$table} table in the clean schema.");
        }

        $this->assertTrue(Schema::hasColumns('attendance_sessions', ['open_employee_id']));
        $this->assertFalse(Schema::hasTable('request_approvals'));
        $this->assertTrue(Schema::hasColumns('approvals', [
            'approval_kind',
            'request_id',
            'step',
            'subject_type',
            'subject_id',
            'requested_by',
            'actor_id',
        ]));
        $this->assertFalse(Schema::hasColumn('payroll_items', 'components'));
        $this->assertSame(0, DB::table('statutory_tables')->count());
        $this->assertSame(0, DB::table('pay_rules')->count());
    }

    public function test_approval_and_payroll_consolidation_rolls_back_when_tables_are_empty(): void
    {
        $migration = require database_path('migrations/2026_12_05_100001_consolidate_approval_records_and_payroll_components.php');

        $migration->down();

        $this->assertTrue(Schema::hasTable('request_approvals'));
        $this->assertTrue(Schema::hasColumn('payroll_items', 'components'));
        $this->assertTrue(Schema::hasColumn('approvals', 'decided_by'));

        $migration->up();

        $this->assertFalse(Schema::hasTable('request_approvals'));
        $this->assertFalse(Schema::hasColumn('payroll_items', 'components'));
        $this->assertTrue(Schema::hasColumn('approvals', 'actor_id'));
    }

    public function test_approval_and_payroll_consolidation_refuses_non_empty_tables(): void
    {
        $migration = require database_path('migrations/2026_12_05_100001_consolidate_approval_records_and_payroll_components.php');

        $migration->down();
        Schema::drop('request_approvals');
        Schema::create('request_approvals', function (Blueprint $table): void {
            $table->id();
        });
        DB::table('request_approvals')->insert(['id' => 1]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('request_approvals');
        $migration->up();
    }

    public function test_schema_cleanup_refuses_to_remove_non_empty_configuration_data(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('setting_key');
            $table->text('value')->nullable();
        });

        DB::table('settings')->insert([
            'setting_key' => 'preserve-me',
            'value' => 'existing value',
        ]);

        $migration = require database_path('migrations/2026_12_05_100000_remove_redundant_hrms_and_unused_storage_tables.php');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('settings');
        $migration->up();
    }

    public function test_schema_cleanup_rollback_restores_removed_tables(): void
    {
        $migration = require database_path('migrations/2026_12_05_100000_remove_redundant_hrms_and_unused_storage_tables.php');

        $migration->down();

        foreach (['leave_balances', 'settings', 'cache', 'cache_locks', 'sessions'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected rollback to restore {$table}.");
        }

        $migration->up();

        foreach (['leave_balances', 'settings', 'cache', 'cache_locks', 'sessions'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Expected cleanup to remove {$table} again.");
        }
    }
}
