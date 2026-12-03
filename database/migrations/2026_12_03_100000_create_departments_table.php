<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
            $table->string('company_scope', 50)->storedAs("COALESCE(company_id, '__unassigned_company__')");
            $table->string('name');
            $table->foreignId('parent_id')->nullable()->constrained('departments')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['company_scope', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
