<?php

namespace Database\Seeders;

use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ImportReceiptService;
use Illuminate\Database\Seeder;

class DemoImportReceiptSeeder extends Seeder
{
    public function run(ImportReceiptService $service): void
    {
        $suppliers = [
            ['name' => 'Shopee Việt Nam', 'tax_code' => '0312123456', 'phone' => '19001221', 'email' => 'b2b@shopee.vn', 'address' => 'TP. Hồ Chí Minh'],
            ['name' => 'Lazada Việt Nam', 'tax_code' => '0313456789', 'phone' => '19001066', 'email' => 'supplier@lazada.vn', 'address' => 'TP. Hồ Chí Minh'],
            ['name' => 'Tiki Corporation', 'tax_code' => '0309532909', 'phone' => '19006067', 'email' => 'partners@tiki.vn', 'address' => 'TP. Hồ Chí Minh'],
        ];
        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(['name' => $supplier['name']], [...$supplier, 'is_active' => true]);
        }

        $admin = User::where('email', 'admin@gmail.com')->first();
        $variants = ProductVariant::query()->with('product')->where('status', 'active')->get();
        $warehouses = Warehouse::whereIn('code', ['TPHCM-01', 'BD-01', 'CT-01'])->get();
        $supplierModels = Supplier::active()->get();
        if (! $admin || $variants->isEmpty() || $warehouses->isEmpty() || $supplierModels->isEmpty()) {
            return;
        }

        $completedCount = 12;
        for ($index = 0; $index < $completedCount; $index++) {
            $date = now()->subDays(60 - ($index * 5))->setTime(8 + ($index % 4), 30, 0);
            $warehouse = $warehouses[$index % $warehouses->count()];
            $supplier = $supplierModels[$index % $supplierModels->count()];
            $selected = $index === 0
                ? $variants
                : $variants->slice(($index * 10) % $variants->count(), 10)->values();

            $details = $selected->map(function (ProductVariant $variant) use ($index) {
                $price = (int) ($variant->cost_price ?: $variant->price);

                return [
                    'product_variant_id' => $variant->id,
                    'quantity' => 60 + (($index % 4) * 10),
                    'unit_cost' => max(1000, (int) round($price * 0.82)),
                    'discount_amount' => 0,
                    'tax_rate' => 10,
                ];
            })->all();

            $receipt = $service->create([
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'invoice_symbol' => 'HĐ'.($index + 1),
                'invoice_number' => str_pad((string) (2026000 + $index), 7, '0', STR_PAD_LEFT),
                'invoice_date' => $date->toDateString(),
                'discount_amount' => 0,
                'shipping_fee' => 0,
                'note' => 'Phiếu nhập hàng kỳ '.$date->format('d/m/Y').', nhập qua nhà cung cấp '.$supplier->name.'.',
                'details' => $details,
            ], $admin);

            $service->confirm($receipt, $admin);
            $receipt->update([
                'created_at' => $date,
                'updated_at' => $date,
                'confirmed_at' => $date->copy()->addHours(3),
            ]);
        }

        $lastCompleted = $variants->take(5);
        $draft = $service->create([
            'supplier_id' => $supplierModels->first()->id,
            'warehouse_id' => $warehouses->first()->id,
            'invoice_symbol' => 'HD-NHAP',
            'invoice_number' => 'PENDING-001',
            'invoice_date' => now()->subDay()->toDateString(),
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'note' => 'Phiếu nháp đang chờ kiểm tra hàng hóa.',
            'details' => $lastCompleted->map(fn (ProductVariant $variant) => [
                'product_variant_id' => $variant->id,
                'quantity' => 8,
                'unit_cost' => (int) round((($variant->cost_price ?: $variant->price)) * 0.82),
                'discount_amount' => 0,
                'tax_rate' => 10,
            ])->all(),
        ], $admin);

        $draftTwo = $service->create([
            'supplier_id' => $supplierModels->last()->id,
            'warehouse_id' => $warehouses->last()->id,
            'invoice_symbol' => 'HD-NHAP',
            'invoice_number' => 'PENDING-002',
            'invoice_date' => now()->toDateString(),
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'note' => 'Phiếu nháp chờ đối chiếu hóa đơn nhà cung cấp.',
            'details' => $variants->skip(10)->take(3)->map(fn (ProductVariant $variant) => [
                'product_variant_id' => $variant->id,
                'quantity' => 10,
                'unit_cost' => (int) round((($variant->cost_price ?: $variant->price)) * 0.82),
                'discount_amount' => 0,
                'tax_rate' => 10,
            ])->all(),
        ], $admin);

        $cancelReceipt = $service->create([
            'supplier_id' => $supplierModels->first()->id,
            'warehouse_id' => $warehouses->first()->id,
            'invoice_symbol' => 'HD-HUY',
            'invoice_number' => 'CANCEL-001',
            'invoice_date' => now()->subDays(3)->toDateString(),
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'note' => 'Phiếu ban đầu sai số lượng hóa đơn.',
            'details' => $variants->take(2)->map(fn (ProductVariant $variant) => [
                'product_variant_id' => $variant->id,
                'quantity' => 4,
                'unit_cost' => (int) round((($variant->cost_price ?: $variant->price)) * 0.82),
                'discount_amount' => 0,
                'tax_rate' => 10,
            ])->all(),
        ], $admin);
        $service->confirm($cancelReceipt, $admin);
        $service->cancel($cancelReceipt, $admin, 'Hủy phiếu do sai số lượng trên hóa đơn.');

        $this->command->info('DemoImportReceiptSeeder: 12 phiếu hoàn thành, 2 phiếu nháp, 1 phiếu hủy.');
    }
}
