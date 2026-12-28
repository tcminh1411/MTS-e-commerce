<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('cost_before', 15, 2)->nullable();
            $table->decimal('cost_after', 15, 2)->nullable();
            $table->integer('variant_stock_before')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropColumn(['cost_before', 'cost_after', 'variant_stock_before']));
    }
};
