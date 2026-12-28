<?php

namespace Tests\Feature\Shop;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\CartService;
use App\Services\VNPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CheckoutQuoteTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $variant;

    private ShippingRate $rate;

    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        $product = Product::create(['name' => 'Test', 'slug' => 'test', 'status' => 'active', 'price' => 100000]);
        $this->variant = ProductVariant::create([
            'product_id' => $product->id, 'name' => 'Blue', 'sku' => 'BLUE', 'price' => 100000, 'status' => 'active', 'stock' => 10,
        ]);
        $zone = ShippingZone::create(['name' => 'Local', 'code' => 'LOCAL', 'provinces' => ['TP. Hồ Chí Minh'], 'is_active' => true]);
        $this->rate = ShippingRate::create(['zone_id' => $zone->id, 'name' => 'Fast', 'fee' => 10000, 'is_active' => true]);
        $this->data = [
            'recipient_name' => 'Nguyễn An', 'recipient_phone' => '0901234567', 'recipient_email' => 'an@example.com',
            'province' => 'TP. Hồ Chí Minh', 'shipping_address' => '123 Hoa', 'note' => 'Giao buổi sáng',
            'shipping_rate_id' => $this->rate->id, 'payment_method' => 'cod',
        ];
        $this->withSession([])->withCookie(config('session.cookie'), session()->getId());
    }

    private function addItem(): CartItem
    {
        return app(CartService::class)->add($this->variant->product, $this->variant, 1);
    }

    private function open(): string
    {
        return $this->get(route('checkout.index'))->assertOk()->assertSee('name="quote_id"', false)->viewData('quoteId');
    }

    private function assertBlocked(array $data): void
    {
        $this->post(route('checkout.place'), $data)
            ->assertRedirect(route('checkout.index'))->assertSessionHasNoErrors()
            ->assertSessionHas('checkout_review')->assertSessionHasInput('recipient_name', 'Nguyễn An');
        foreach (['orders', 'order_items', 'coupon_usages', 'payment_transactions', 'order_status_history'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public static function changes(): array
    {
        return [
            'increase' => ['increase', 130000],
            'decrease' => ['decrease', 90000],
            'quantity' => ['quantity', 210000],
            'variant at same price' => ['variant', 110000],
            'shipping' => ['fee', 120000],
            'weight surcharge' => ['weight', 140000],
            'price and fee offset' => ['offset', 110000],
        ];
    }

    #[DataProvider('changes')]
    public function test_guest_must_review_changed_cart_once(string $change, int $total): void
    {
        $item = $this->addItem();
        $data = $this->data + ['quote_id' => $this->open(), 'total' => $total, 'shipping_fee' => 0, 'unit_price' => 1];
        match ($change) {
            'increase' => $this->variant->update(['price' => 120000]),
            'decrease' => $this->variant->update(['sale_price' => 80000]),
            'quantity' => $item->update(['quantity' => 2]),
            'variant' => $item->update(['variant_id' => ProductVariant::create([
                'product_id' => $item->product_id, 'name' => 'Red', 'sku' => 'RED', 'price' => 100000, 'status' => 'active', 'stock' => 10,
            ])->id]),
            'fee' => $this->rate->update(['fee' => 20000]),
            'weight' => $this->variant->update(['weight_gram' => 3500]),
            'offset' => [$this->variant->update(['price' => 90000]), $this->rate->update(['fee' => 20000])],
        };
        $this->assertBlocked($data);
        $this->assertDatabaseHas('cart_items', $item->only(['id', 'quantity', 'variant_id']));
        $page = $this->get(route('checkout.index'))->assertOk()->assertSee('Xác nhận lại và đặt hàng')
            ->assertSee('Nguyễn An')->assertSee('123 Hoa')->assertSee('0901234567')->assertSee('an@example.com')->assertSee('Giao buổi sáng');
        $data['quote_id'] = $page->viewData('quoteId');
        $this->post(route('checkout.place'), $data)->assertSessionMissing('checkout_review');
        $order = Order::sole();
        $this->assertSame($total, $order->total);
        $this->assertSame($item->variant_id, $order->items->sole()->variant_id);
        $this->assertDatabaseCount('cart_items', 0);
    }

    #[DataProvider('discountChanges')]
    public function test_coupon_change_requires_review_before_vnpay(bool $expired): void
    {
        $this->actingAs(User::factory()->create());
        $this->addItem();
        $coupon = Coupon::create(['code' => 'SAVE', 'name' => 'Save', 'type' => 'fixed', 'value' => 5000, 'used_count' => 0, 'is_active' => true]);
        $quote = $this->withCredentials()->postJson(route('checkout.check-coupon'), [
            'quote_id' => $this->open(), 'coupon_code' => 'SAVE',
        ])->assertOk()->assertJsonPath('discount', 5000)->json('quote_id');
        $coupon->update($expired ? ['is_active' => false] : ['value' => 10000]);
        $data = $this->data + ['quote_id' => $quote, 'coupon_code' => 'SAVE'];
        $data['payment_method'] = 'vnpay';
        $gateway = $this->mock(VNPayService::class);
        $this->assertBlocked($data);
        $gateway->shouldNotHaveReceived('buildPaymentUrl');
        $this->assertSame(0, (int) $coupon->fresh()->used_count);
        $this->assertDatabaseCount('cart_items', 1);

        $page = $this->get(route('checkout.index'))->assertOk()->assertSee('Xác nhận lại và đặt hàng')
            ->assertViewHas('preview', fn ($preview) => $preview['discount'] === ($expired ? 0 : 10000));
        $data['quote_id'] = $page->viewData('quoteId');
        if ($expired) {
            $page->assertSee('Mã giảm giá không tồn tại hoặc đã hết hạn.')->assertDontSee('value="SAVE"', false);
            unset($data['coupon_code']);
        }
        $gateway->shouldReceive('buildPaymentUrl')->once()->andReturn('https://example.test/payment');
        $this->post(route('checkout.place'), $data)->assertRedirect('https://example.test/payment');
        $this->assertSame($expired ? 110000 : 100000, Order::sole()->total);
        $this->assertDatabaseCount('coupon_usages', $expired ? 0 : 1);
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public static function discountChanges(): array
    {
        return ['expired' => [true], 'larger discount' => [false]];
    }

    public function test_buy_now_and_cart_tabs_keep_independent_selections_and_prices(): void
    {
        $this->actingAs(User::factory()->create());
        $this->addItem();
        $cartQuote = $this->open();
        $selection = ['product_id' => $this->variant->product_id, 'variant_id' => $this->variant->id, 'quantity' => 2];
        $this->withSession(['checkout.buy_now' => $selection]);
        $buyQuote = $this->open();
        $this->assertNotSame($cartQuote, $buyQuote);
        $this->variant->update(['price' => 80000]);
        $this->get(route('checkout.index', ['from' => 'cart']))->assertOk();
        $this->assertBlocked(['quote_id' => $buyQuote, 'payment_method' => 'vnpay'] + $this->data);
        $review = $this->get(route('checkout.index'))->assertOk()->assertViewHas('isBuyNow', true)->assertViewHas('subtotal', 160000);
        $this->assertBlocked(['quote_id' => $cartQuote] + $this->data);
        $this->get(route('checkout.index'))->assertViewHas('isBuyNow', false)->assertViewHas('subtotal', 80000);
        $this->post(route('checkout.place'), ['quote_id' => $review->viewData('quoteId')] + $this->data);
        $this->assertSame(170000, Order::sole()->total);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_coupon_preview_cannot_silently_refresh_the_displayed_product_price(): void
    {
        $this->actingAs(User::factory()->create());
        $this->addItem();
        $quote = $this->open();
        $this->variant->update(['price' => 130000]);
        Coupon::create(['code' => 'SAVE', 'name' => 'Save', 'type' => 'fixed', 'value' => 5000, 'used_count' => 0, 'is_active' => true]);
        $updated = $this->withCredentials()->postJson(route('checkout.check-coupon'), [
            'quote_id' => $quote, 'coupon_code' => 'SAVE',
        ])->assertOk()->json('quote_id');
        $this->assertNotSame($quote, $updated);
        $this->assertBlocked(['quote_id' => $updated, 'coupon_code' => 'SAVE'] + $this->data);
        $this->get(route('checkout.index'))->assertOk()->assertViewHas('subtotal', 130000);
    }

    public function test_another_session_cannot_reuse_a_quote_even_with_identical_items(): void
    {
        $this->actingAs(User::factory()->create());
        $this->addItem();
        $quote = $this->open();
        session()->regenerate();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->assertBlocked(['quote_id' => $quote] + $this->data);
    }

    public function test_missing_forged_and_expired_quotes_cannot_create_orders(): void
    {
        $this->addItem();
        $quote = $this->open();
        $this->assertBlocked($this->data);
        $this->assertBlocked(['quote_id' => 'invalid'] + $this->data);
        $this->travel(31)->minutes();
        $this->assertBlocked(['quote_id' => $quote] + $this->data);
        $this->assertDatabaseCount('cart_items',1);
    }
}
