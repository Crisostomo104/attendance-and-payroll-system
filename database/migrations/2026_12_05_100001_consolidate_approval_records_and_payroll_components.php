<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES_REQUIRING_EMPTY_STATE = [
        'approvals',
        'request_approvals',
        'payroll_items',
    ];

    public function up(): void
    {
        $this->ensureTablesAreEmpty();

        Schema::dropIfExists('request_approvals');
        Schema::drop('approvals');

        Schema::create('approvals', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
            $table->enum('approval_kind', ['request_step', 'maker_checker']);
            $table->foreignId('request_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('step')->nullable();
            $table->string('subject_type', 120)->nullable();
            $table->char('subject_id', 26)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('decision', 24)->default('pending');
            $table->dateTime('decided_at')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index(['request_id', 'step']);
            $table->index(['subject_type', 'subject_id']);
            $table->index(['actor_id', 'decision']);
            $table->index(['decision', 'created_at']);
        });

        Schema::table('payroll_items', function (Blueprint $table): void {
            $table->dropColumn('components');
        });
    }

    public function down(): void
    {
        $this->ensureTablesAreEmpty();

        Schema::drop('approvals');

        Schema::create('approvals', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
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

        Schema::create('request_approvals', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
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

        Schema::table('payroll_items', function (Blueprint $table): void {
            $table->json('components')->default('{}');
        });
    }

    private function ensureTablesAreEmpty(): void
    {
        foreach (self::TABLES_REQUIRING_EMPTY_STATE as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Cannot consolidate {$table}: it contains rows. Preserve or transform the data before applying this migration.");
            }
        }
    }
};
