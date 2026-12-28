<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\VNPayService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CheckoutSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create());
    }

    public function test_returning_to_cart_checkout_discards_buy_now_even_if_cart_is_empty(): void
    {
        $this->withSession(['checkout.buy_now' => ['product_id' => 1, 'quantity' => 1]])
            ->get(route('checkout.index', ['from' => 'cart']))
            ->assertRedirect(route('cart.index'))->assertSessionHas('error')
            ->assertSessionMissing('checkout.buy_now');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_coupon_check_rejects_empty_cart_without_recording_usage(): void
    {
        $this->postJson(route('checkout.check-coupon'), ['coupon_code' => 'TEST'])
            ->assertUnprocessable()->assertJsonPath('ok', false)
            ->assertJsonPath('discount', 0)->assertJsonPath('message', 'Giỏ hàng đang trống.');
        $this->assertDatabaseCount('coupon_usages', 0);
    }

    public static function invalidSelections(): array
    {
        return [
            'corrupted session' => ['invalid'],
            'zero items' => [['quantity' => 0]],
            'over limit' => [['quantity' => 100]],
            'invalid product id' => [['product_id' => 'bad']],
            'missing product' => [['product_id' => 999999]],
            'variant required' => [['variant_id' => null]],
            'unknown variant' => [['variant_id' => 999999]],
            'variant no longer offered' => [[], 'inactive'],
        ];
    }

    #[DataProvider('invalidSelections')]
    public function test_invalid_buy_now_rejects_coupon_and_clears_selection_on_checkout(array|string $change, string $status = 'active'): void
    {
        $product = Product::create([
            'name' => 'Phone', 'slug' => 'phone', 'price' => 100000, 'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id, 'sku' => 'PHONE-B', 'name' => 'Blue',
            'is_default' => true, 'stock' => 120, 'status' => $status,
        ]);
        $selection = is_array($change) ? $change + [
            'product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 1,
        ] : $change;

        $this->withSession(['checkout.buy_now' => $selection])
            ->postJson(route('checkout.check-coupon'), ['coupon_code' => 'TEST'])
            ->assertUnprocessable()->assertJsonPath('ok', false)
            ->assertJsonPath('discount', 0)->assertJsonPath('message', 'Thông tin mua ngay không còn hợp lệ.');
        $this->get(route('checkout.index'))->assertRedirect(route('products.index'))
            ->assertSessionHas('error')->assertSessionMissing('checkout.buy_now');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('coupon_usages', 0);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(120, $variant->fresh()->stock);
    }

    private function paymentData(): array
    {
        $province = 'TP. Hồ Chí Minh';
        $zone = ShippingZone::create([
            'name' => 'Local', 'code' => 'LOCAL', 'provinces' => [$province], 'is_active' => true,
        ]);
        $rate = ShippingRate::create([
            'zone_id' => $zone->id, 'name' => 'Standard', 'fee' => 0, 'is_active' => true,
        ]);

        return [
            'recipient_name' => 'Test customer', 'recipient_phone' => '0900000000',
            'shipping_address' => 'Test address', 'province' => $province,
            'shipping_rate_id' => $rate->id, 'payment_method' => 'vnpay',
        ];
    }

    public function test_malformed_buy_now_session_cannot_create_order_or_start_payment(): void
    {
        $this->mock(VNPayService::class)->shouldNotReceive('buildPaymentUrl');
        $this->withSession(['checkout.buy_now' => 'invalid'])
            ->post(route('checkout.place'), $this->paymentData())
            ->assertSessionHasNoErrors()->assertSessionHas('error')
            ->assertSessionMissing('checkout.buy_now');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_vnpay_buy_now_redirects_with_unpaid_order_and_preserves_stock(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Notification::fake();
        $product = Product::create([
            'name' => 'Tablet', 'slug' => 'tablet', 'price' => 100000, 'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id, 'sku' => 'TABLET-A', 'name' => 'Black',
            'is_default' => true, 'stock' => 3, 'status' => 'active', 'price' => 100000,
        ]);
        $selection = ['product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 2];
        $url = 'https://payment.example.test/checkout';
        $this->mock(VNPayService::class)->shouldReceive('buildPaymentUrl')->once()
            ->withArgs(fn (Order $order, string $ip) => $order->exists && $order->user_id === auth()->id()
                && $order->payment_status === 'unpaid' && $ip !== '')
            ->andReturn($url);

        $data = $this->paymentData();
        $data['quote_id'] = $this->withSession(['checkout.buy_now' => $selection])
            ->get(route('checkout.index'))->assertOk()->viewData('quoteId');
        $this->withCookie(config('session.cookie'), session()->getId())
            ->post(route('checkout.place'), $data)
            ->assertSessionHasNoErrors()->assertRedirect($url)->assertSessionMissing('checkout.buy_now');

        $order = Order::sole();
        $this->assertNull($order->payments()->sole()->cart_snapshot);
        $this->assertSame('pending', $order->status);
        $this->assertSame('vnpay', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id] + $selection);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
