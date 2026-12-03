<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const APPEND_ONLY_TABLES = [
        'scan_attempts',
        'attendance_logs',
        'leave_ledger',
        'payslips',
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException("HRMS schema triggers are not implemented for the {$driver} database driver.");
        }

        Schema::table('employees', function (Blueprint $table): void {
            $table->foreignId('supervisor_id')->nullable()->constrained('employees')->restrictOnDelete();
            $table->text('tin')->nullable();
            $table->text('sss')->nullable();
            $table->text('philhealth')->nullable();
            $table->text('pagibig')->nullable();
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->ulid('company_id')->nullable()->index();
        });

        $this->createScopedTable('employee_documents', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('type', 80);
            $table->string('private_path', 1024);
            $table->string('mime', 150);
            $table->unsignedBigInteger('size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'type']);
        });

        $this->createScopedTable('salary_structures', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('basic_rate');
            $table->string('pay_basis', 20);
            $table->json('allowances')->nullable();
            $table->date('effective_from');
            $table->string('status', 20)->default('pending');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'effective_from']);
            $table->index(['employee_id', 'status', 'effective_from']);
        });

        $this->createScopedTable('bank_accounts', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('bank_name', 150);
            $table->string('account_name', 255);
            $table->text('account_no');
            $table->string('status', 20)->default('pending');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->date('usable_from')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'status']);
        });

        $this->createScopedTable('shifts', function (Blueprint $table): void {
            $table->string('name', 120);
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('crosses_midnight')->default(false);
            $table->unsignedSmallInteger('grace_minutes')->default(0);
            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique('name');
        });

        $this->createScopedTable('employee_shifts', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'shift_id', 'effective_from']);
            $table->index(['employee_id', 'effective_from', 'effective_to']);
        });

        $this->createScopedTable('qr_tokens', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->string('status', 20)->default('active');
            $table->dateTime('issued_at');
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason', 255)->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'status']);
        });

        $this->createScopedTable('scanner_stations', function (Blueprint $table): void {
            $table->string('name', 120)->unique();
            $table->string('location', 255)->nullable();
            $table->text('secret');
            $table->string('status', 20)->default('inactive');
            $table->dateTime('last_seen_at')->nullable();
            $table->string('allowed_ip', 45)->nullable();
            $table->boolean('requires_photo')->default(true);
            $table->timestamps();
        });

        $this->createScopedTable('scan_attempts', function (Blueprint $table): void {
            $table->foreignId('station_id')->constrained('scanner_stations')->restrictOnDelete();
            $table->char('token_hash', 64)->nullable();
            $table->string('result', 24);
            $table->string('reason', 255)->nullable();
            $table->string('nonce', 128);
            $table->dateTime('kiosk_time')->nullable();
            $table->dateTime('server_time');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['station_id', 'nonce']);
            $table->index(['station_id', 'server_time']);
            $table->index(['result', 'server_time']);
        });

        $this->createScopedTable('attendance_sessions', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('time_in_log_id')->nullable()->unique();
            $table->foreignId('time_out_log_id')->nullable()->unique();
            $table->string('status', 20)->default('OPEN');
            $table->date('work_date');
            $table->unsignedBigInteger('open_employee_id')->nullable()
                ->storedAs("CASE WHEN status = 'OPEN' THEN employee_id ELSE NULL END");
            $table->timestamps();
            $table->unique('open_employee_id');
            $table->index(['employee_id', 'work_date']);
            $table->index(['status', 'work_date']);
        });

        $this->createScopedTable('attendance_logs', function (Blueprint $table): void {
            $table->foreignId('session_id')->constrained('attendance_sessions')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('type', 8);
            $table->dateTime('server_time');
            $table->dateTime('kiosk_time')->nullable();
            $table->foreignId('station_id')->nullable()->constrained('scanner_stations')->restrictOnDelete();
            $table->string('photo_path', 1024)->nullable();
            $table->string('source', 30)->default('scanner');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['employee_id', 'server_time']);
            $table->index(['session_id', 'type']);
            $table->index(['station_id', 'server_time']);
        });

        Schema::table('attendance_sessions', function (Blueprint $table): void {
            $table->foreign('time_in_log_id')->references('id')->on('attendance_logs')->restrictOnDelete();
            $table->foreign('time_out_log_id')->references('id')->on('attendance_logs')->restrictOnDelete();
        });

        $this->createScopedTable('requests', function (Blueprint $table): void {
            $table->string('type', 30);
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('filed_by')->constrained('users')->restrictOnDelete();
            $table->date('date_from');
            $table->date('date_to')->nullable();
            $table->decimal('hours', 6, 2)->nullable();
            $table->string('reason_code', 80)->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('attachment_id')->nullable()->constrained('employee_documents')->restrictOnDelete();
            $table->string('status', 24)->default('pending');
            $table->unsignedSmallInteger('current_step')->default(1);
            $table->timestamps();
            $table->index(['employee_id', 'status']);
            $table->index(['status', 'date_from', 'date_to']);
        });

        $this->createScopedTable('request_approvals', function (Blueprint $table): void {
            $table->foreignId('request_id')->constrained('requests')->restrictOnDelete();
            $table->unsignedSmallInteger('step');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 24);
            $table->text('comment')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
            $table->index(['request_id', 'step']);
            $table->index(['actor_id', 'decision']);
        });

        $this->createScopedTable('leave_types', function (Blueprint $table): void {
            $table->string('name', 120)->unique();
            $table->string('code', 40)->unique();
            $table->boolean('allows_negative')->default(false);
            $table->json('accrual_rule')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $this->createScopedTable('leave_balances', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('opening_balance', 8, 2)->default(0);
            $table->decimal('available_balance', 8, 2)->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'year']);
        });

        $this->createScopedTable('leave_ledger', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('request_id')->nullable()->constrained('requests')->restrictOnDelete();
            $table->string('entry_type', 20);
            $table->decimal('amount', 8, 2);
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['employee_id', 'leave_type_id', 'created_at']);
        });

        $this->createScopedTable('holidays', function (Blueprint $table): void {
            $table->date('date')->unique();
            $table->string('name', 160);
            $table->string('type', 32);
            $table->unsignedSmallInteger('year');
            $table->timestamps();
            $table->index(['year', 'type']);
        });

        $this->createScopedTable('statutory_tables', function (Blueprint $table): void {
            $table->string('kind', 24);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['kind', 'effective_from']);
            $table->index(['kind', 'status', 'effective_from']);
        });

        $this->createScopedTable('statutory_rows', function (Blueprint $table): void {
            $table->foreignId('statutory_table_id')->constrained('statutory_tables')->restrictOnDelete();
            $table->unsignedInteger('sort_order');
            $table->unsignedBigInteger('range_min')->nullable();
            $table->unsignedBigInteger('range_max')->nullable();
            $table->bigInteger('employee_fixed')->nullable();
            $table->bigInteger('employer_fixed')->nullable();
            $table->decimal('employee_rate', 6, 4)->nullable();
            $table->decimal('employer_rate', 6, 4)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['statutory_table_id', 'sort_order']);
            $table->index(['statutory_table_id', 'range_min', 'range_max']);
        });

        $this->createScopedTable('pay_rules', function (Blueprint $table): void {
            $table->string('code', 80);
            $table->decimal('multiplier', 6, 4)->nullable();
            $table->decimal('day_divisor', 8, 4)->nullable();
            $table->decimal('hours_per_day', 6, 2)->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['code', 'effective_from']);
            $table->index(['code', 'status', 'effective_from']);
        });

        $this->createScopedTable('payroll_periods', function (Blueprint $table): void {
            $table->string('type', 30);
            $table->date('date_from');
            $table->date('date_to');
            $table->date('pay_date')->nullable();
            $table->string('status', 24)->default('open');
            $table->dateTime('attendance_locked_at')->nullable();
            $table->foreignId('attendance_locked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['type', 'date_from']);
            $table->index(['status', 'date_from', 'date_to']);
        });

        $this->createScopedTable('payroll_runs', function (Blueprint $table): void {
            $table->foreignId('period_id')->constrained('payroll_periods')->restrictOnDelete();
            $table->string('run_type', 24)->default('regular');
            $table->string('status', 24)->default('draft');
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('locked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('locked_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('sent_at')->nullable();
            $table->bigInteger('total_gross')->default(0);
            $table->bigInteger('total_deductions')->default(0);
            $table->bigInteger('total_net')->default(0);
            $table->foreignId('exception_ack_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('exception_ack_at')->nullable();
            $table->char('input_hash', 64)->nullable();
            $table->timestamps();
            $table->index(['period_id', 'status']);
        });

        $this->createScopedTable('payroll_items', function (Blueprint $table): void {
            $table->foreignId('run_id')->constrained('payroll_runs')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->json('components');
            $table->bigInteger('gross')->default(0);
            $table->bigInteger('deductions')->default(0);
            $table->bigInteger('net')->default(0);
            $table->timestamps();
            $table->unique(['run_id', 'employee_id']);
            $table->index(['employee_id', 'run_id']);
        });

        $this->createScopedTable('payroll_item_lines', function (Blueprint $table): void {
            $table->foreignId('item_id')->constrained('payroll_items')->restrictOnDelete();
            $table->string('code', 80);
            $table->string('kind', 24);
            $table->string('label', 160);
            $table->bigInteger('amount');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['item_id', 'code']);
        });

        $this->createScopedTable('payslips', function (Blueprint $table): void {
            $table->foreignId('payroll_item_id')->unique()->constrained('payroll_items')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->json('snapshot');
            $table->char('content_hash', 64);
            $table->dateTime('issued_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['employee_id', 'issued_at']);
        });

        $this->createScopedTable('adjustments', function (Blueprint $table): void {
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('original_payslip_id')->nullable()->constrained('payslips')->restrictOnDelete();
            $table->bigInteger('amount');
            $table->text('reason');
            $table->string('status', 24)->default('pending');
            $table->foreignId('apply_in_run_id')->nullable()->constrained('payroll_runs')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'status']);
        });

        $this->createScopedTable('approvals', function (Blueprint $table): void {
            $table->string('subject_type', 120);
            $table->char('subject_id', 26);
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('decision', 24)->default('pending');
            $table->dateTime('decided_at')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
            $table->index(['decision', 'created_at']);
        });

        $this->createScopedTable('exception_flags', function (Blueprint $table): void {
            $table->foreignId('run_id')->constrained('payroll_runs')->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 80);
            $table->string('severity', 20);
            $table->json('detail')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('acknowledged_at')->nullable();
            $table->timestamps();
            $table->index(['run_id', 'severity']);
            $table->index(['employee_id', 'code']);
        });

        $this->createScopedTable('email_logs', function (Blueprint $table): void {
            $table->foreignId('payslip_id')->constrained('payslips')->restrictOnDelete();
            $table->string('channel', 40);
            $table->string('status', 24);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['payslip_id', 'channel']);
        });

        $this->createScopedTable('settings', function (Blueprint $table): void {
            $table->string('setting_key', 120)->unique();
            $table->longText('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        $this->createScopedTable('attendance_corrections', function (Blueprint $table): void {
            $table->foreignId('session_id')->nullable()->constrained('attendance_sessions')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('work_date');
            $table->string('field', 80);
            $table->text('original_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('reason_code', 80);
            $table->text('reason');
            $table->foreignId('request_id')->nullable()->constrained('requests')->restrictOnDelete();
            $table->string('status', 24)->default('pending');
            $table->dateTime('applied_at')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'work_date', 'status']);
            $table->index(['session_id', 'status']);
        });

        $this->createAppendOnlyTriggers();
    }

    public function down(): void
    {
        $this->dropAppendOnlyTriggers();

        Schema::table('attendance_sessions', function (Blueprint $table): void {
            $table->dropForeign(['time_in_log_id']);
            $table->dropForeign(['time_out_log_id']);
        });

        foreach ([
            'attendance_corrections',
            'settings',
            'email_logs',
            'exception_flags',
            'approvals',
            'adjustments',
            'payslips',
            'payroll_item_lines',
            'payroll_items',
            'payroll_runs',
            'payroll_periods',
            'pay_rules',
            'statutory_rows',
            'statutory_tables',
            'holidays',
            'leave_ledger',
            'leave_balances',
            'leave_types',
            'request_approvals',
            'requests',
            'attendance_logs',
            'attendance_sessions',
            'scan_attempts',
            'scanner_stations',
            'qr_tokens',
            'employee_shifts',
            'shifts',
            'bank_accounts',
            'salary_structures',
            'employee_documents',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex('audit_logs_company_id_index');
            $table->dropColumn('company_id');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropForeign(['supervisor_id']);
            $table->dropColumn(['supervisor_id', 'tin', 'sss', 'philhealth', 'pagibig']);
        });
    }

    private function createScopedTable(string $name, callable $define): void
    {
        Schema::create($name, function (Blueprint $table) use ($define): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
            $define($table);
        });
    }

    private function createAppendOnlyTriggers(): void
    {
        $driver = DB::getDriverName();

        foreach (self::APPEND_ONLY_TABLES as $table) {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::unprepared("CREATE TRIGGER {$table}_no_update BEFORE UPDATE ON {$table} FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table} is append-only'");
                DB::unprepared("CREATE TRIGGER {$table}_no_delete BEFORE DELETE ON {$table} FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table} is append-only'");
            } elseif ($driver === 'sqlite') {
                DB::unprepared("CREATE TRIGGER {$table}_no_update BEFORE UPDATE ON {$table} BEGIN SELECT RAISE(ABORT, '{$table} is append-only'); END");
                DB::unprepared("CREATE TRIGGER {$table}_no_delete BEFORE DELETE ON {$table} BEGIN SELECT RAISE(ABORT, '{$table} is append-only'); END");
            }
        }
    }

    private function dropAppendOnlyTriggers(): void
    {
        foreach (self::APPEND_ONLY_TABLES as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_no_update");
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_no_delete");
        }
    }
};
