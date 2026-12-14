<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\ShippingFeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingFeeTest extends TestCase
{
    use RefreshDatabase;

    public function test_place_order_applies_freeship_nationwide(): void
    {
        [$user, $variant, $rate] = $this->makeFixture(baseFee: 40_000, weightGram: 1_000);
        $this->actingAs($user);

        // Set subtotal >= 5M bằng cách thêm cart item
        $this->addToCart($variant, qty: 1, unitPrice: 6_000_000);

        $order = app(OrderService::class)->placeOrder([
            'recipient_name' => 'A',
            'recipient_phone' => '0900000000',
            'recipient_email' => 'a@b.c',
            'shipping_address' => 'addr',
            'province' => 'Hà Nội',
            'shipping_rate_id' => $rate->id,
            'payment_method' => 'cod',
        ]);

        $this->assertSame(0, $order->shipping_fee);
        $this->assertSame(6_000_000, $order->total);
    }

    public function test_place_order_adds_bulky_fee_below_freeship(): void
    {
        [$user, $variant, $rate] = $this->makeFixture(baseFee: 40_000, weightGram: 12_000);
        $this->actingAs($user);

        // subtotal 1M (không freeship), weight 12kg -> base 40k + bulky 60k = 100k
        $this->addToCart($variant, qty: 1, unitPrice: 1_000_000);

        $order = app(OrderService::class)->placeOrder([
            'recipient_name' => 'A',
            'recipient_phone' => '0900000000',
            'recipient_email' => 'a@b.c',
            'shipping_address' => 'addr',
            'province' => 'Hà Nội',
            'shipping_rate_id' => $rate->id,
            'payment_method' => 'cod',
        ]);

        $this->assertSame(100_000, $order->shipping_fee);
        $this->assertSame(1_100_000, $order->total);
    }

    public function test_shipping_thresholds_and_bulky_surcharges(): void
    {
        $service = app(ShippingFeeService::class);
        foreach ([
            ['Hà Nội', 2_000_000, 2_999, 0, false],
            ['Hà Nội', 2_000_000, 3_000, 30_000, false],
            ['Hà Nội', 4_999_999, 9_999, 30_000, false],
            ['Hà Nội', 4_999_999, 10_000, 60_000, false],
            ['Hà Nội', 5_000_000, 10_000, 0, true],
            ['Cần Thơ', 1_999_999, 10_000, 60_000, false],
            ['Cần Thơ', 2_000_000, 10_000, 0, true],
        ] as [$province, $subtotal, $grams, $bulky, $free]) {
            $base = $free ? 0 : 40_000;
            $this->assertSame([
                'fee' => $base + $bulky,
                'breakdown' => ['base' => $base, 'bulky' => $bulky, 'freeship' => $free],
            ], $service->calculate($province, $subtotal, $grams, 40_000), "$province / $subtotal / $grams");
        }
    }

    private function makeFixture(int $baseFee, int $weightGram): array
    {
        $user = User::factory()->create();
        $zone = ShippingZone::create([
            'name' => 'Test',
            'code' => 'TST',
            'provinces' => ['Hà Nội'],
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $rate = ShippingRate::create([
            'zone_id' => $zone->id,
            'name' => 'Tiêu chuẩn',
            'fee' => $baseFee,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'name' => 'P',
            'slug' => 'p',
            'sku' => 'P1',
            'price' => 1,
            'status' => 'active',
            'weight_gram' => $weightGram,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'V1',
            'name' => 'V',
            'price' => 1,
            'weight_gram' => $weightGram,
            'is_default' => true,
            'stock' => 100,
            'status' => 'active',
        ]);

        return [$user, $variant, $rate];
    }

    private function addToCart(ProductVariant $variant, int $qty, int $unitPrice): void
    {
        $variant->update(['price' => $unitPrice]);
        app(CartService::class)->add($variant->product, $variant, $qty);
    }
}
