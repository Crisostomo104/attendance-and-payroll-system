<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException("Append-only audit triggers are not implemented for the {$driver} database driver.");
        }

        Schema::create('audit_log_heads', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->char('last_hash', 64);
            $table->unsignedBigInteger('last_log_id')->nullable();
        });

        DB::table('audit_log_heads')->insert([
            'id' => 1,
            'last_hash' => str_repeat('0', 64),
            'last_log_id' => null,
        ]);

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->dateTime('occurred_at');
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('actor_role', 255)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->string('action', 120);
            $table->string('subject_type', 120);
            $table->char('subject_id', 26);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->char('previous_hash', 64);
            $table->char('row_hash', 64)->unique();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['actor_id', 'occurred_at']);
        });

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::unprepared("CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only'");
            DB::unprepared("CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only'");
        } elseif ($driver === 'sqlite') {
            DB::unprepared("CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END");
            DB::unprepared("CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb' || $driver === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_no_delete');
        }

        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('audit_log_heads');
    }
};
