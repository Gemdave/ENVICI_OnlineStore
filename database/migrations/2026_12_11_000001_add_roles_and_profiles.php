<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Add role columns to users and create the employee and customer profile tables.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->index();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('employee_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('employee_type', 20)->default('commission');
            $table->unsignedInteger('fixed_commission_bp')->default(0);
            $table->unsignedInteger('admin_fee_bp')->default(0);
            $table->timestamps();
        });

        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('allocated_employee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('phone', 40)->nullable();
            $table->unsignedBigInteger('revising_request_id')->nullable();
            $table->timestamps();
        });
    }

    // Reverse the changes above.
    public function down(): void
    {
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('employee_profiles');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
