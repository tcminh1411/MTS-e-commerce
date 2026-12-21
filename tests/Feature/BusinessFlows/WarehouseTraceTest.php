<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseTraceTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_history_and_variants_are_scoped_to_each_warehouse(): void
    {
        $product = Product::create(['name' => 'Phone', 'slug' => 'phone', 'status' => 'active']);
        $rows = [];
        foreach (['A', 'B'] as $code) {
            $warehouse = Warehouse::create(['name' => 'Kho '.$code, 'code' => $code, 'is_active' => true]);
            $variant = ProductVariant::create([
                'product_id' => $product->id, 'name' => $code, 'sku' => 'SKU-'.$code,
                'stock' => 3, 'status' => 'active',
            ]);
            $keys = ['warehouse_id' => $warehouse->id, 'product_variant_id' => $variant->id, 'quantity' => 3];
            Inventory::create($keys);
            $movement = StockMovement::create($keys + [
                'type' => 'adjust', 'stock_before' => 0, 'stock_after' => 3, 'reference_type' => 'manual',
            ]);
            $rows[] = [$warehouse, $variant, $movement];
        }
        foreach ($rows as [$warehouse, $variant, $movement]) {
            $this->assertTrue($warehouse->variants()->sole()->is($variant));
            $this->assertTrue($warehouse->movements()->sole()->is($movement));
            $this->assertTrue($movement->warehouse->is($warehouse));
            $this->assertTrue($movement->variant->is($variant));
        }
    }

    public function test_movement_cannot_identify_both_a_customer_and_an_employee(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Mỗi dòng chỉ có một người thực hiện.');
        StockMovement::create(['created_by_admin_id' => 1, 'created_by_user_id' => 2]);
    }
}
