<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
            $table->string('company_scope', 50)->storedAs("COALESCE(company_id, '__unassigned_company__')");
            $table->string('employee_no');
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->date('birthdate');
            $table->string('contact', 255);
            $table->text('address')->nullable();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('position_id');
            $table->string('employment_type', 50);
            $table->date('hire_date');
            $table->string('status', 20)->default('pending');
            $table->date('termination_date')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('activated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->foreign(['department_id', 'position_id'])
                ->references(['department_id', 'id'])
                ->on('positions')
                ->restrictOnDelete();
            $table->unique(['company_scope', 'employee_no']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
