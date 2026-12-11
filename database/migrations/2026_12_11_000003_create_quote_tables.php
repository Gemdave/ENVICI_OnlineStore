<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Create the quote request, quote, order and payment proof tables.
    public function up(): void
    {
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('parent_request_id')->nullable()->index();
            $table->string('status', 20)->default('requested')->index();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('unavailable_note')->nullable();
            $table->string('close_reason', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('quote_request_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_request_id')->constrained('quote_requests')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->string('item_name', 190);
            $table->text('item_description')->nullable();
            $table->unsignedInteger('quantity');
            $table->foreignId('design_file_id')->nullable()->constrained('design_files')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_request_id')->constrained('quote_requests')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('users');
            $table->string('status', 20)->default('sent')->index();
            $table->unsignedInteger('commission_bp')->default(0);
            $table->unsignedInteger('admin_fee_bp')->default(0);
            $table->unsignedInteger('vat_bp')->default(0);
            $table->timestamp('valid_until');
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('admin_fee_cents');
            $table->unsignedBigInteger('vat_cents');
            $table->unsignedBigInteger('total_cents');
            $table->timestamp('sent_at');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained('quotes')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items');
            $table->string('item_name', 190);
            $table->text('item_description')->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('base_unit_cents');
            $table->unsignedInteger('commission_bp_applied')->default(0);
            $table->unsignedBigInteger('unit_price_cents');
            $table->unsignedBigInteger('line_total_cents');
            $table->boolean('is_overridden')->default(false);
            $table->string('override_reason')->nullable();
            $table->foreignId('design_file_id')->nullable()->constrained('design_files')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->unique()->constrained('quotes');
            $table->foreignId('customer_id')->constrained('users');
            $table->string('status', 30)->default('awaiting_payment')->index();
            $table->timestamp('placed_at')->nullable();
            $table->foreignId('placed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 120);
            $table->string('status', 20)->default('pending')->index();
            $table->string('reject_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    // Reverse the changes above.
    public function down(): void
    {
        Schema::dropIfExists('payment_proofs');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('quote_request_lines');
        Schema::dropIfExists('quote_requests');
    }
};
