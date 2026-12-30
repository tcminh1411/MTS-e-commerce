<?php

namespace Tests;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\Warehouse;
use Illuminate\Support\Str;

trait OrderFixture
{
    private Warehouse $warehouse;

    private ProductVariant $variant;

    private array $data;

    private array $item;

    private function prepareCheckout(int $stock = 3): void
    {
        $this->warehouse = Warehouse::firstOrCreate(['code' => 'A'], ['name' => 'A', 'is_active' => true]);
        $this->variant = $this->createVariant($stock);
        $zone = ShippingZone::firstOrCreate(['code' => 'LOCAL'], ['name' => 'Local', 'provinces' => ['TP. Hồ Chí Minh'], 'is_active' => true]);
        $rate = $zone->rates()->firstOrCreate(['name' => 'Fast'], ['fee' => 10000, 'is_active' => true]);
        $this->data = ['recipient_name' => 'An', 'recipient_phone' => '0901234567', 'shipping_address' => '23 Hoa', 'province' => 'TP. Hồ Chí Minh', 'shipping_rate_id' => $rate->id, 'payment_method' => 'cod'];
        $this->item = ['product_id' => $this->variant->product_id, 'variant_id' => $this->variant->id, 'quantity' => 1];
    }

    private function createVariant(int $stock): ProductVariant
    {
        $sku = Str::random(12);
        $product = Product::create(['name' => 'Phone', 'slug' => $sku, 'price' => 100000, 'status' => 'active']);
        $variant = $product->variants()->create(['name' => 'Blue', 'sku' => $sku, 'stock' => $stock, 'price' => 100000, 'cost_price' => 40000, 'status' => 'active']);
        $this->warehouse->inventories()->create(['product_variant_id' => $variant->id, 'quantity' => $stock]);

        return $variant;
    }
}
