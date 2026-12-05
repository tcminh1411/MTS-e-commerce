<?php

namespace Database\Seeders;

use App\Models\ImportReceipt;
use App\Models\ImportReceiptDetail;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class DemoImportReceiptSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->first();
        $supplier = Supplier::first();
        $warehouse = Warehouse::first();

        if (! $admin || ! $supplier || ! $warehouse) {
            return;
        }

        $receipt = ImportReceipt::create([
            'code' => ImportReceipt::nextCode(),
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => ImportReceipt::STATUS_DRAFT,
            'invoice_symbol' => 'C26TAA',
            'invoice_number' => '0000123',
            'invoice_date' => now()->toDateString(),
            'created_by' => $admin->id,
        ]);

        foreach (ProductVariant::limit(3)->get() as $variant) {
            $detail = new ImportReceiptDetail([
                'import_receipt_id' => $receipt->id,
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product?->name ?? 'SP',
                'sku' => $variant->sku,
                'quantity' => 10,
                'unit_cost' => (int) ($variant->cost_price ?? 100000),
                'tax_rate' => 10,
            ]);
            $detail->recalculate();
            $detail->save();
        }

        // Không confirm trong seeder — để admin tự bấm để demo luồng
        $receipt->update([
            'subtotal' => (int) $receipt->details()->sum(fn ($d) => $d->unit_cost * $d->quantity),
            'tax_amount' => (int) $receipt->details()->sum('tax_amount'),
        ]);
        $receipt->update([
            'total' => $receipt->subtotal + $receipt->tax_amount,
        ]);
    }
}
