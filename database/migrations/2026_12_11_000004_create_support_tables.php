<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Create the flag, audit, mail log and settings tables.
    public function up(): void
    {
        Schema::create('price_mismatch_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items');
            $table->foreignId('quote_request_id')->constrained('quote_requests')->cascadeOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained('quotes')->nullOnDelete();
            $table->foreignId('employee_id')->constrained('users');
            $table->unsignedInteger('catalogue_price_cents');
            $table->unsignedInteger('supplier_price_cents')->nullable();
            $table->text('note')->nullable();
            $table->boolean('resolved')->default(false);
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('commission_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained('quotes')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('users');
            $table->string('reason', 20);
            $table->unsignedInteger('commission_bp')->default(0);
            $table->unsignedInteger('threshold_bp')->default(0);
            $table->boolean('reviewed')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('details')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('mail_logs', function (Blueprint $table) {
            $table->id();
            $table->string('to_address');
            $table->string('subject');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    // Reverse the changes above.
    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('mail_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('commission_flags');
        Schema::dropIfExists('price_mismatch_flags');
    }
};
