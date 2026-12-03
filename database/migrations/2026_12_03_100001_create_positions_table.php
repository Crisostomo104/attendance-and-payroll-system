<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['department_id', 'name']);
            $table->unique(['department_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('positions');
    }
};
