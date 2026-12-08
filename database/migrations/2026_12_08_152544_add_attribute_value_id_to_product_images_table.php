<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->foreignId('attribute_value_id')
                ->nullable()
                ->after('variant_id')
                ->constrained('attribute_values')
                ->nullOnDelete();
            $table->unique(
                ['product_id', 'attribute_value_id'],
                'product_images_product_attribute_value_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropUnique('product_images_product_attribute_value_unique');
            $table->dropConstrainedForeignId('attribute_value_id');
        });
    }
};
