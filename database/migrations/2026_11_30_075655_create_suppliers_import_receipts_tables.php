<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Suppliers
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('tax_code', 50)->nullable();     // MST
            $table->string('phone', 30)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('name');
            $table->index('is_active');
            $table->index('tax_code');
        });

        // 2. Import receipts (phiếu nhập)
        Schema::create('import_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();                         // PN-2026-0001
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();
            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->enum('status', ['draft', 'completed', 'cancelled'])
                ->default('draft');

            // Hóa đơn đầu vào (có thể chưa có khi tạo draft)
            $table->string('invoice_symbol', 20)->nullable();
            $table->string('invoice_number', 50)->nullable();
            $table->date('invoice_date')->nullable();

            // Tiền — unsignedBigInteger, đơn vị VND (không dùng decimal)
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('shipping_fee')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('total')->default(0);

            $table->text('note')->nullable();

            // Audit — cho phép xoá user, không chặn; null thì giữ chứng từ
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();

            $table->timestamps();

            $table->index(['supplier_id', 'status']);
            $table->index(['warehouse_id', 'status']);
            $table->index('status');
            $table->index('invoice_date');
        });

        // 3. Import receipt details (dòng hàng)
        Schema::create('import_receipt_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_receipt_id')
                ->constrained('import_receipts')
                ->cascadeOnDelete();                                      // xoá phiếu → xoá dòng
            $table->foreignId('product_variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete();

            // Snapshot — giống order_items, giữ nguyên dù product đổi tên/SKU
            $table->string('product_name', 255);
            $table->string('sku', 100);

            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_cost');                     // giá nhập chưa thuế
            $table->unsignedBigInteger('discount_amount')->default(0);

            // tax_rate = % (10 = 10%). NULL = không chịu thuế, 0 = thuế 0%
            $table->unsignedTinyInteger('tax_rate')->nullable();
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->unsignedBigInteger('line_total')->default(0);

            $table->timestamps();

            $table->index('import_receipt_id');
            $table->index('product_variant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_receipt_details');
        Schema::dropIfExists('import_receipts');
        Schema::dropIfExists('suppliers');
    }
};
