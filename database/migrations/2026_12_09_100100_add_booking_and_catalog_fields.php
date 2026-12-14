<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('category')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->unsignedSmallInteger('buffer_minutes')->default(20);
        });

        Schema::table('parts', function (Blueprint $table) {
            $table->text('description')->nullable();
        });

        Schema::table('supplier_part_prices', function (Blueprint $table) {
            $table->unsignedInteger('max_quantity')->default(100);
            $table->decimal('bulk_discount_percent', 5, 2)->default(0);
        });

        Schema::table('cars', function (Blueprint $table) {
            $table->string('image_path')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('buffer_minutes')->default(20);
            $table->text('complaint')->nullable();
            $table->string('payment_method')->default('cash'); // cash | online
            $table->unsignedBigInteger('promo_code_id')->nullable();
            $table->decimal('promo_discount', 10, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->boolean('is_client_supplied')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('is_client_supplied');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
            $table->dropColumn(['buffer_minutes', 'complaint', 'payment_method', 'promo_code_id', 'promo_discount', 'paid_at']);
        });

        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });

        Schema::table('supplier_part_prices', function (Blueprint $table) {
            $table->dropColumn(['max_quantity', 'bulk_discount_percent']);
        });

        Schema::table('parts', function (Blueprint $table) {
            $table->dropColumn('description');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['category', 'duration_minutes', 'buffer_minutes']);
        });
    }
};
