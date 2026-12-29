<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedInteger('reserved_stock')->default(0);
        });

        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 16)->default('held');
            $table->timestamps();
            $table->unique(['order_id', 'product_variant_id']);
            $table->index(['product_variant_id', 'status', 'warehouse_id'], 'reservation_availability');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('reserved_stock'));
    }
};
