<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PayTrust consolidated schema.
 *
 * Flattens the old 44-table HRMS layout into a small set of wide tables:
 *   - employees  (extended with department / position / shift / bank /
 *                 salary / identity / QR snapshots)
 *   - attendance (sessions + logs + scans + corrections)
 *   - requests   (requests + approvals + leave ledger)
 *   - payroll    (periods + runs + items + payslips + rules + exceptions +
 *                 email delivery)
 *   - settings   (key/value store scoped by company)
 *
 * Framework-owned tables (users, permissions, jobs, audit logs, holidays,
 * id card requests, migrations, ...) are deliberately left untouched.
 */
return new class extends Migration
{
    /** @var string[] Dependent/detail tables first, parents last. */
    private const LEGACY_TABLES = [
        'attendance_corrections',
        'attendance_logs',
        'scan_attempts',
        'attendance_sessions',
        'email_logs',
        'exception_flags',
        'adjustments',
        'payslips',
        'payroll_item_lines',
        'payroll_items',
        'payroll_runs',
        'payroll_periods',
        'statutory_rows',
        'statutory_tables',
        'pay_rules',
        'leave_ledger',
        'leave_types',
        'approvals',
        'requests',
        'employee_documents',
        'salary_structures',
        'bank_accounts',
        'employee_shifts',
        'shifts',
        'scanner_stations',
        'qr_tokens',
        'positions',
        'departments',
    ];

    public function up(): void
    {
        $this->dropLegacyTables();
        $this->extendEmployeesTable();
        $this->createAttendanceTable();
        $this->createRequestsTable();
        $this->createPayrollTable();
        $this->createSettingsTable();
    }

    public function down(): void
    {
        // The consolidated tables go away first; "requests" is rebuilt below
        // with its original (pre-consolidation) shape.
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('requests');
        Schema::dropIfExists('payroll');
        Schema::dropIfExists('settings');

        $this->removeEmployeeSnapshotColumns();
        $this->restoreLegacyTables();
    }

    // ------------------------------------------------------------------
    // up() helpers
    // ------------------------------------------------------------------

    private function dropLegacyTables(): void
    {
        // A few of the legacy tables reference each other in both directions
        // (attendance_sessions <-> attendance_logs).  FK checks have to be
        // suspended so the drop order is safe on MySQL/MariaDB as well.
        Schema::disableForeignKeyConstraints();

        try {
            if (Schema::hasTable('employees')) {
                try {
                    Schema::table('employees', function (Blueprint $table): void {
                        $table->dropForeign(['department_id']);
                    });
                } catch (\Throwable) {
                }

                try {
                    Schema::table('employees', function (Blueprint $table): void {
                        $table->dropForeign(['department_id', 'position_id']);
                    });
                } catch (\Throwable) {
                }

                Schema::table('employees', function (Blueprint $table): void {
                    if (Schema::hasColumn('employees', 'department_id')) {
                        $table->unsignedBigInteger('department_id')->nullable()->change();
                    }
                    if (Schema::hasColumn('employees', 'position_id')) {
                        $table->unsignedBigInteger('position_id')->nullable()->change();
                    }
                });
            }

            foreach (self::LEGACY_TABLES as $table) {
                Schema::dropIfExists($table);
            }

            // The old settings table was removed by an earlier migration but
            // may have been restored by its down().  Clear it before creating
            // the consolidated replacement.
            Schema::dropIfExists('settings');
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Add a single column only when it is not already present.  Laravel emits
     * one ALTER TABLE ... ADD COLUMN per call on SQLite, which keeps this
     * portable and avoids re-adding the generated company_scope column.
     */
    private function addEmployeeColumn(string $name, callable $definition): void
    {
        if (Schema::hasColumn('employees', $name)) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) use ($definition): void {
            $definition($table);
        });
    }

    private function extendEmployeesTable(): void
    {
        // department_id and position_id already exist on employees (see
        // 2026_12_03_100002_create_employees_table.php) and must stay as-is.
        // Only the denormalised snapshot columns are appended here.

        // Department / position snapshots.
        $this->addEmployeeColumn('department_name', fn (Blueprint $t) => $t->string('department_name', 120)->nullable());
        $this->addEmployeeColumn('department_public_id', fn (Blueprint $t) => $t->char('department_public_id', 26)->nullable());
        $this->addEmployeeColumn('department_parent_id', fn (Blueprint $t) => $t->unsignedBigInteger('department_parent_id')->nullable());
        $this->addEmployeeColumn('position_name', fn (Blueprint $t) => $t->string('position_name', 120)->nullable());
        $this->addEmployeeColumn('position_public_id', fn (Blueprint $t) => $t->char('position_public_id', 26)->nullable());

        // Shift snapshot.
        $this->addEmployeeColumn('shift_id', fn (Blueprint $t) => $t->unsignedBigInteger('shift_id')->nullable());
        $this->addEmployeeColumn('shift_name', fn (Blueprint $t) => $t->string('shift_name', 120)->nullable());
        $this->addEmployeeColumn('shift_start_time', fn (Blueprint $t) => $t->string('shift_start_time')->nullable());
        $this->addEmployeeColumn('shift_end_time', fn (Blueprint $t) => $t->string('shift_end_time')->nullable());
        $this->addEmployeeColumn('shift_grace_minutes', fn (Blueprint $t) => $t->integer('shift_grace_minutes')->default(0));
        $this->addEmployeeColumn('shift_break_minutes', fn (Blueprint $t) => $t->integer('shift_break_minutes')->default(0));
        $this->addEmployeeColumn('shift_crosses_midnight', fn (Blueprint $t) => $t->boolean('shift_crosses_midnight')->default(false));
        $this->addEmployeeColumn('shift_is_active', fn (Blueprint $t) => $t->boolean('shift_is_active')->default(true));
        $this->addEmployeeColumn('shift_effective_from', fn (Blueprint $t) => $t->date('shift_effective_from')->nullable());
        $this->addEmployeeColumn('shift_effective_to', fn (Blueprint $t) => $t->date('shift_effective_to')->nullable());

        // Bank account snapshot.
        $this->addEmployeeColumn('bank_name', fn (Blueprint $t) => $t->string('bank_name', 150)->nullable());
        $this->addEmployeeColumn('account_name', fn (Blueprint $t) => $t->string('account_name', 255)->nullable());
        $this->addEmployeeColumn('account_no', fn (Blueprint $t) => $t->text('account_no')->nullable());
        $this->addEmployeeColumn('bank_status', fn (Blueprint $t) => $t->string('bank_status')->default('pending'));
        $this->addEmployeeColumn('usable_from', fn (Blueprint $t) => $t->date('usable_from')->nullable());

        // Salary snapshot.
        $this->addEmployeeColumn('basic_rate', fn (Blueprint $t) => $t->decimal('basic_rate', 12, 2)->default(0));
        $this->addEmployeeColumn('pay_basis', fn (Blueprint $t) => $t->string('pay_basis')->default('monthly'));
        $this->addEmployeeColumn('allowances', fn (Blueprint $t) => $t->text('allowances')->nullable());
        $this->addEmployeeColumn('salary_effective_from', fn (Blueprint $t) => $t->date('salary_effective_from')->nullable());
        $this->addEmployeeColumn('salary_status', fn (Blueprint $t) => $t->string('salary_status')->default('pending'));

        // Identity document snapshot.
        $this->addEmployeeColumn('id_type', fn (Blueprint $t) => $t->string('id_type', 80)->nullable());
        $this->addEmployeeColumn('id_path', fn (Blueprint $t) => $t->string('id_path', 1024)->nullable());
        $this->addEmployeeColumn('id_mime', fn (Blueprint $t) => $t->string('id_mime', 150)->nullable());
        $this->addEmployeeColumn('id_size', fn (Blueprint $t) => $t->unsignedInteger('id_size')->nullable());
        $this->addEmployeeColumn('id_uploaded_by', fn (Blueprint $t) => $t->unsignedBigInteger('id_uploaded_by')->nullable());

        // QR credential snapshot.  SQLite does not allow a UNIQUE constraint
        // on a column added with ALTER TABLE, so the index is created in a
        // separate statement (which works on both MySQL and SQLite).
        $this->addEmployeeColumn('qr_token_hash', fn (Blueprint $t) => $t->char('qr_token_hash', 64)->nullable());
        $this->addEmployeeColumn('qr_status', fn (Blueprint $t) => $t->string('qr_status')->default('active'));
        $this->addEmployeeColumn('qr_issued_at', fn (Blueprint $t) => $t->dateTime('qr_issued_at')->nullable());
        $this->addEmployeeColumn('qr_revoked_at', fn (Blueprint $t) => $t->dateTime('qr_revoked_at')->nullable());
        $this->addEmployeeColumn('qr_revoked_by', fn (Blueprint $t) => $t->unsignedBigInteger('qr_revoked_by')->nullable());
        $this->addEmployeeColumn('qr_reason', fn (Blueprint $t) => $t->string('qr_reason', 255)->nullable());

        Schema::table('employees', function (Blueprint $table): void {
            $table->unique('qr_token_hash', 'employees_qr_token_hash_unique');
        });
    }

    private function createScopedTable(string $name, callable $definition): void
    {
        Schema::create($name, function (Blueprint $table) use ($definition): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
            $definition($table);
            $table->timestamps();
        });
    }

    private function createAttendanceTable(): void
    {
        $this->createScopedTable('attendance', function (Blueprint $table): void {
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->date('work_date')->nullable();
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->string('shift_name', 120)->nullable();
            $table->string('status')->default('OPEN');

            $table->dateTime('time_in_at')->nullable();
            $table->string('time_in_source', 24)->nullable();
            $table->dateTime('time_in_kiosk_at')->nullable();
            $table->string('time_in_station', 120)->nullable();
            $table->string('time_in_photo', 1024)->nullable();

            $table->dateTime('time_out_at')->nullable();
            $table->string('time_out_source', 24)->nullable();
            $table->dateTime('time_out_kiosk_at')->nullable();
            $table->string('time_out_station', 120)->nullable();
            $table->string('time_out_photo', 1024)->nullable();

            $table->char('scan_token_hash', 64)->nullable();
            $table->string('scan_result', 24)->nullable();
            $table->string('scan_nonce', 128)->nullable();
            $table->dateTime('scan_server_time')->nullable();

            $table->string('correction_field', 80)->nullable();
            $table->text('correction_original')->nullable();
            $table->text('correction_new')->nullable();
            $table->string('correction_reason_code', 80)->nullable();
            $table->text('correction_reason')->nullable();
            $table->string('correction_status')->default('pending');
            $table->dateTime('correction_applied_at')->nullable();
            $table->unsignedBigInteger('correction_requested_by')->nullable();

            // Stored generated column: only one open session per employee.
            $table->unsignedBigInteger('open_employee_id')->nullable()
                ->storedAs("CASE WHEN status = 'OPEN' THEN employee_id ELSE NULL END");

            $table->index(['company_id', 'work_date']);
            $table->index(['employee_id', 'work_date']);
            $table->index(['status', 'work_date']);
            $table->index(['scan_token_hash']);
            $table->unique('open_employee_id');
        });
    }

    private function createRequestsTable(): void
    {
        $this->createScopedTable('requests', function (Blueprint $table): void {
            $table->string('type', 30)->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->unsignedBigInteger('filed_by')->nullable();
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->decimal('hours', 6, 2)->nullable();
            $table->string('reason_code', 80)->nullable();
            $table->text('reason')->nullable();
            $table->string('attachment_path', 1024)->nullable();
            $table->string('status')->default('pending');
            $table->unsignedSmallInteger('current_step')->default(1);
            $table->text('approval_log')->nullable();

            $table->string('leave_type_name', 120)->nullable();
            $table->string('leave_type_code', 40)->nullable();
            $table->boolean('leave_type_is_active')->default(true);
            $table->decimal('leave_balance_amount', 8, 2)->nullable();
            $table->string('leave_entry_type', 20)->nullable();
            $table->string('leave_entry_reason', 255)->nullable();
            $table->unsignedBigInteger('leave_created_by')->nullable();

            $table->index(['company_id', 'status']);
            $table->index(['employee_id', 'status']);
            $table->index(['status', 'date_from', 'date_to']);
        });
    }

    private function createPayrollTable(): void
    {
        $this->createScopedTable('payroll', function (Blueprint $table): void {
            $table->unsignedBigInteger('employee_id')->nullable();

            $table->string('period_type', 30)->nullable();
            $table->char('month_year', 7)->nullable();
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->date('pay_date')->nullable();
            $table->string('period_status')->default('open');

            $table->string('run_status')->default('draft');
            $table->string('run_type', 30)->default('regular');
            $table->unsignedBigInteger('prepared_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('locked_at')->nullable();
            $table->dateTime('sent_at')->nullable();

            $table->decimal('basic_pay', 12, 2)->default(0);
            $table->decimal('allowance', 12, 2)->default(0);
            $table->decimal('overtime_pay', 12, 2)->default(0);
            $table->decimal('holiday_pay', 12, 2)->default(0);
            $table->decimal('other_earnings', 12, 2)->default(0);
            $table->decimal('gross_amount', 12, 2)->default(0);

            $table->decimal('sss_deduction', 12, 2)->default(0);
            $table->decimal('philhealth_deduction', 12, 2)->default(0);
            $table->decimal('pagibig_deduction', 12, 2)->default(0);
            $table->decimal('tax_deduction', 12, 2)->default(0);
            $table->decimal('other_deductions', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);

            $table->string('statutory_kind', 24)->nullable();
            $table->date('statutory_effective_from')->nullable();
            $table->decimal('statutory_rate', 6, 4)->nullable();
            $table->decimal('statutory_fixed', 12, 2)->nullable();

            $table->string('pay_rule_code', 80)->nullable();
            $table->decimal('pay_rule_multiplier', 6, 4)->nullable();
            $table->decimal('pay_rule_divisor', 8, 4)->nullable();

            $table->string('payslip_no', 30)->nullable();
            $table->char('payslip_public_id', 26)->nullable();
            $table->text('snapshot')->nullable();
            $table->char('content_hash', 64)->nullable();
            $table->char('input_hash', 64)->nullable();
            $table->dateTime('issued_at')->nullable();

            $table->string('exception_code', 80)->nullable();
            $table->string('exception_severity', 20)->nullable();
            $table->text('exception_detail')->nullable();

            $table->string('email_status')->default('pending');
            $table->integer('email_attempts')->default(0);
            $table->dateTime('email_sent_at')->nullable();

            $table->index(['company_id', 'employee_id']);
            $table->index(['month_year', 'period_type']);
            $table->index(['issued_at']);
        });
    }

    private function createSettingsTable(): void
    {
        $this->createScopedTable('settings', function (Blueprint $table): void {
            $table->string('setting_key', 120);
            $table->text('setting_value')->nullable();
            $table->string('scope', 100)->nullable();

            // SQLite treats NULLs as distinct in a UNIQUE index, so a plain
            // unique(scope, setting_key) would allow duplicate global keys.
            // A deterministic generated key closes that gap on both engines.
            $table->string('scope_key', 120)->storedAs("COALESCE(scope, '__global__')");
            $table->unique(['scope_key', 'setting_key']);
        });
    }

    // ------------------------------------------------------------------
    // down() helpers
    // ------------------------------------------------------------------

    private function removeEmployeeSnapshotColumns(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        // SQLite refuses to drop a column that is part of an index.
        try {
            Schema::table('employees', function (Blueprint $table): void {
                $table->dropUnique('employees_qr_token_hash_unique');
            });
        } catch (\Throwable $e) {
            // The index may already be gone; nothing else to do here.
        }

        $columns = [
            'department_name', 'department_public_id', 'department_parent_id',
            'position_name', 'position_public_id',
            'shift_id', 'shift_name', 'shift_start_time', 'shift_end_time',
            'shift_grace_minutes', 'shift_break_minutes', 'shift_crosses_midnight',
            'shift_is_active', 'shift_effective_from', 'shift_effective_to',
            'bank_name', 'account_name', 'account_no', 'bank_status', 'usable_from',
            'basic_rate', 'pay_basis', 'allowances', 'salary_effective_from', 'salary_status',
            'id_type', 'id_path', 'id_mime', 'id_size', 'id_uploaded_by',
            'qr_token_hash', 'qr_status', 'qr_issued_at', 'qr_revoked_at',
            'qr_revoked_by', 'qr_reason',
        ];

        $existing = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn('employees', $column)
        ));

        foreach (array_chunk($existing, 8) as $chunk) {
            Schema::table('employees', function (Blueprint $table) use ($chunk): void {
                $table->dropColumn($chunk);
            });
        }
    }

    /**
     * Restore the essential shape of the tables removed in up().  Guarded with
     * hasTable() so a rollback remains safe even if only part of the schema
     * was present to begin with.
     */
    private function restoreLegacyTables(): void
    {
        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->string('company_scope', 50)->storedAs("COALESCE(company_id, '__unassigned_company__')");
                $table->string('name');
                $table->foreignId('parent_id')->nullable();
                $table->timestamps();
                $table->unique(['company_scope', 'name']);
            });
        }

        if (! Schema::hasTable('positions')) {
            Schema::create('positions', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('department_id');
                $table->string('name');
                $table->timestamps();
                $table->unique(['department_id', 'name']);
                $table->unique(['department_id', 'id']);
            });
        }

        if (! Schema::hasTable('shifts')) {
            Schema::create('shifts', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->string('name', 120)->unique();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->boolean('crosses_midnight')->default(false);
                $table->unsignedSmallInteger('grace_minutes')->default(0);
                $table->unsignedSmallInteger('break_minutes')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employee_shifts')) {
            Schema::create('employee_shifts', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('employee_id');
                $table->foreignId('shift_id');
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->timestamps();
                $table->unique(['employee_id', 'shift_id', 'effective_from']);
                $table->index(['employee_id', 'effective_from', 'effective_to']);
            });
        }

        if (! Schema::hasTable('qr_tokens')) {
            Schema::create('qr_tokens', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('employee_id');
                $table->char('token_hash', 64)->unique();
                $table->string('status', 20)->default('active');
                $table->dateTime('issued_at')->nullable();
                $table->dateTime('revoked_at')->nullable();
                $table->unsignedBigInteger('revoked_by')->nullable();
                $table->string('reason', 255)->nullable();
                $table->timestamps();
                $table->index(['employee_id', 'status']);
            });
        }

        if (! Schema::hasTable('attendance_sessions')) {
            Schema::create('attendance_sessions', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('employee_id');
                $table->foreignId('shift_id')->nullable();
                $table->unsignedBigInteger('time_in_log_id')->nullable();
                $table->unsignedBigInteger('time_out_log_id')->nullable();
                $table->string('status', 20)->default('OPEN');
                $table->date('work_date');
                $table->unsignedBigInteger('open_employee_id')->nullable()
                    ->storedAs("CASE WHEN status = 'OPEN' THEN employee_id ELSE NULL END");
                $table->timestamps();
                $table->unique('open_employee_id');
                $table->index(['employee_id', 'work_date']);
                $table->index(['status', 'work_date']);
            });
        }

        if (! Schema::hasTable('attendance_logs')) {
            Schema::create('attendance_logs', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('session_id');
                $table->foreignId('employee_id');
                $table->string('type', 8);
                $table->dateTime('server_time');
                $table->dateTime('kiosk_time')->nullable();
                $table->unsignedBigInteger('station_id')->nullable();
                $table->string('photo_path', 1024)->nullable();
                $table->string('source', 30)->default('scanner');
                $table->timestamp('created_at')->useCurrent();
                $table->index(['employee_id', 'server_time']);
                $table->index(['session_id', 'type']);
            });
        }

        if (! Schema::hasTable('attendance_corrections')) {
            Schema::create('attendance_corrections', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('session_id')->nullable();
                $table->foreignId('employee_id');
                $table->date('work_date');
                $table->string('field', 80);
                $table->text('original_value')->nullable();
                $table->text('new_value')->nullable();
                $table->string('reason_code', 80);
                $table->text('reason');
                $table->unsignedBigInteger('request_id')->nullable();
                $table->string('status', 24)->default('pending');
                $table->dateTime('applied_at')->nullable();
                $table->timestamps();
                $table->index(['employee_id', 'work_date', 'status']);
            });
        }

        if (! Schema::hasTable('requests')) {
            Schema::create('requests', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->string('type', 30);
                $table->foreignId('employee_id');
                $table->foreignId('filed_by');
                $table->date('date_from');
                $table->date('date_to')->nullable();
                $table->decimal('hours', 6, 2)->nullable();
                $table->string('reason_code', 80)->nullable();
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('attachment_id')->nullable();
                $table->string('status', 24)->default('pending');
                $table->unsignedSmallInteger('current_step')->default(1);
                $table->timestamps();
                $table->index(['employee_id', 'status']);
                $table->index(['status', 'date_from', 'date_to']);
            });
        }

        if (! Schema::hasTable('leave_types')) {
            Schema::create('leave_types', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->string('name', 120)->unique();
                $table->string('code', 40)->unique();
                $table->boolean('allows_negative')->default(false);
                $table->json('accrual_rule')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('leave_ledger')) {
            Schema::create('leave_ledger', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('employee_id');
                $table->foreignId('leave_type_id');
                $table->unsignedBigInteger('request_id')->nullable();
                $table->string('entry_type', 20);
                $table->decimal('amount', 8, 2);
                $table->string('reason', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['employee_id', 'leave_type_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('payroll_periods')) {
            Schema::create('payroll_periods', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->string('type', 30);
                $table->date('date_from');
                $table->date('date_to');
                $table->date('pay_date')->nullable();
                $table->string('status', 24)->default('open');
                $table->dateTime('attendance_locked_at')->nullable();
                $table->timestamps();
                $table->unique(['type', 'date_from']);
                $table->index(['status', 'date_from', 'date_to']);
            });
        }

        if (! Schema::hasTable('payroll_runs')) {
            Schema::create('payroll_runs', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('period_id');
                $table->string('run_type', 24)->default('regular');
                $table->string('status', 24)->default('draft');
                $table->foreignId('prepared_by');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->dateTime('locked_at')->nullable();
                $table->dateTime('sent_at')->nullable();
                $table->bigInteger('total_gross')->default(0);
                $table->bigInteger('total_deductions')->default(0);
                $table->bigInteger('total_net')->default(0);
                $table->char('input_hash', 64)->nullable();
                $table->timestamps();
                $table->index(['period_id', 'status']);
            });
        }

        if (! Schema::hasTable('payroll_items')) {
            Schema::create('payroll_items', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('run_id');
                $table->foreignId('employee_id');
                $table->bigInteger('gross')->default(0);
                $table->bigInteger('deductions')->default(0);
                $table->bigInteger('net')->default(0);
                $table->timestamps();
                $table->unique(['run_id', 'employee_id']);
                $table->index(['employee_id', 'run_id']);
            });
        }

        if (! Schema::hasTable('payslips')) {
            Schema::create('payslips', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->unsignedBigInteger('payroll_item_id')->unique();
                $table->foreignId('employee_id');
                $table->json('snapshot');
                $table->char('content_hash', 64);
                $table->dateTime('issued_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['employee_id', 'issued_at']);
            });
        }

        if (! Schema::hasTable('approvals')) {
            Schema::create('approvals', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->string('approval_kind', 40);
                $table->unsignedBigInteger('request_id')->nullable();
                $table->unsignedSmallInteger('step')->nullable();
                $table->string('subject_type', 120)->nullable();
                $table->char('subject_id', 26)->nullable();
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('decision', 24)->default('pending');
                $table->dateTime('decided_at')->nullable();
                $table->text('comment')->nullable();
                $table->timestamps();
                $table->index(['request_id', 'step']);
                $table->index(['subject_type', 'subject_id']);
                $table->index(['actor_id', 'decision']);
                $table->index(['decision', 'created_at']);
            });
        }
    }
};
