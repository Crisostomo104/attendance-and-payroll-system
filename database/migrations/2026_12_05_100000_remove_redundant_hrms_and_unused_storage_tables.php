<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['settings', 'leave_balances'];

        if (config('cache.default') !== 'database') {
            $tables = array_merge($tables, ['cache', 'cache_locks']);
        }

        if (config('session.driver') !== 'database') {
            $tables[] = 'sessions';
        }

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Cannot remove {$table}: it contains rows. Preserve or resolve the data before applying this migration.");
            }
        }

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('leave_balances')) {
            Schema::create('leave_balances', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->foreignId('employee_id')->constrained()->restrictOnDelete();
                $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
                $table->unsignedSmallInteger('year');
                $table->decimal('opening_balance', 8, 2)->default(0);
                $table->decimal('available_balance', 8, 2)->default(0);
                $table->timestamps();
                $table->unique(['employee_id', 'leave_type_id', 'year']);
            });
        }

        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->ulid('company_id')->nullable()->index();
                $table->string('setting_key', 120)->unique();
                $table->longText('value')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $table): void {
                $table->string('key')->primary();
                $table->mediumText('value');
                $table->integer('expiration');
            });
        }

        if (! Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $table): void {
                $table->string('key')->primary();
                $table->string('owner');
                $table->integer('expiration');
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }
};
