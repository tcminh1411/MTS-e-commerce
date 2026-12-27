<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_checks_all_warehouses_without_rewriting_opening_stock_or_history(): void
    {
        $product = Product::create(['name' => 'Phone', 'slug' => 'phone', 'status' => 'active']);
        $variant = $product->variants()->create(['sku' => 'CHECK-1', 'name' => 'Black', 'stock' => 5]);
        $a = Warehouse::create(['name' => 'A', 'code' => 'A', 'is_active' => true]);
        $b = Warehouse::create(['name' => 'B', 'code' => 'B', 'is_active' => true]);
        $a->inventories()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        $balance = $b->inventories()->create(['product_variant_id' => $variant->id, 'quantity' => 3]);
        $this->artisan('inventory:check')->expectsOutputToContain('0 bất thường')->assertSuccessful();
        $balance->update(['quantity' => -1]);
        $data = ['warehouse_id' => $a->id, 'product_variant_id' => $variant->id, 'reference_type' => 'order', 'reference_id' => 432];
        StockMovement::create($data + ['type' => 'out', 'quantity' => -1, 'stock_before' => 3, 'stock_after' => 1]);
        StockMovement::create($data + ['type' => 'return', 'quantity' => 2, 'stock_before' => 1, 'stock_after' => 3]);
        $this->artisan('inventory:check')->expectsOutputToContain('Tồn âm')->expectsOutputToContain('Biến động #')
            ->expectsOutputToContain('Hoàn vượt 1')->assertFailed();
        $this->assertSame(-1, $balance->fresh()->quantity);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
        StockMovement::create(['warehouse_id' => $b->id, 'type' => 'return', 'quantity' => 3, 'stock_before' => 0, 'stock_after' => 3] + $data);
        $this->artisan('inventory:check')->expectsOutputToContain('Hoàn vượt 1')->expectsOutputToContain('Hoàn vượt 3')->assertFailed();
        $balance->update(['quantity' => 2]);
        $this->artisan('inventory:check')->expectsOutputToContain('SKU CHECK-1: stock=5, tổng kho=4, chênh lệch=1')->assertFailed();
    }
}
