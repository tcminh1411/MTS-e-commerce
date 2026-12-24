<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('pending');
            $table->string('gateway_number', 64)->nullable();
            $table->string('response_code', 2)->nullable();
            $table->string('gateway_status', 2)->nullable();
            $table->json('cart_snapshot')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
