<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 40)->nullable()->after('email');
            $table->date('birthdate')->nullable()->after('phone');
            $table->text('address')->nullable()->after('birthdate');
            $table->string('id_photo_path', 512)->nullable()->after('address');
            $table->timestamp('profile_completed_at')->nullable()->after('id_photo_path');
        });

        Schema::create('id_card_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->ulid('company_id')->nullable()->index();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->restrictOnDelete();
            $table->string('request_type', 24)->default('new');
            $table->string('status', 24)->default('pending');
            $table->text('reason')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('id_card_requests');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'phone',
                'birthdate',
                'address',
                'id_photo_path',
                'profile_completed_at',
            ]);
        });
    }
};
