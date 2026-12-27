<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained();
            $table->foreignId('admin_id')->nullable()->constrained('admins', 'user_id')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('reference', 100);
            $table->text('note');
            $table->timestamp('created_at');
            $table->unique(['order_id', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_refunds');
    }
};
