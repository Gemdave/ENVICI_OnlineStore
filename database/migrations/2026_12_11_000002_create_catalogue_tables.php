<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Create the catalogue, substitutes, price history, design files and cart tables.
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 190);
            $table->text('description')->nullable();
            $table->unsignedInteger('base_price_cents');
            $table->boolean('hidden_from_customers')->default(false);
            $table->boolean('hidden_from_employees')->default(false);
            $table->timestamps();
        });

        Schema::create('item_substitutes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('substitute_item_id')->constrained('items')->cascadeOnDelete();
            $table->unique(['item_id', 'substitute_item_id']);
        });

        Schema::create('item_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->unsignedInteger('old_cents');
            $table->unsignedInteger('new_cents');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('design_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 120);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->foreignId('design_file_id')->nullable()->constrained('design_files')->nullOnDelete();
            $table->timestamps();
        });
    }

    // Reverse the changes above.
    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('design_files');
        Schema::dropIfExists('item_price_histories');
        Schema::dropIfExists('item_substitutes');
        Schema::dropIfExists('items');
    }
};
