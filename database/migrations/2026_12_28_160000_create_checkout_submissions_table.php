<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_submissions', function (Blueprint $table) {
            $table->char('intent_key', 64)->primary();
            $table->char('quote_key', 64)->unique();
            $table->char('request_hash', 64);
            $table->char('cart_hash', 64)->nullable()->index();
            $table->foreignId('order_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_submissions');
    }
};
