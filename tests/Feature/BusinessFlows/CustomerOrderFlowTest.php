<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    private function order(?User $buyer = null, string $status = 'completed', string $method = 'cod'): Order
    {
        return Order::create([
            'order_number' => 'ORD-'.Str::upper(Str::random(10)),
            'user_id' => $buyer?->id, 'status' => $status,
            'payment_status' => $status === 'completed' ? 'paid' : 'unpaid',
            'payment_method' => $method, 'subtotal' => 100000, 'total' => 100000,
            'shipping_fee' => 0, 'discount_amount' => 0, 'shipping_rate_name' => 'Standard',
            'recipient_name' => 'Test customer', 'recipient_phone' => '0900000000',
            'shipping_address' => 'Test address', 'placed_at' => now(),
        ]);
    }

    private function purchase(string $status = 'completed'): array
    {
        $buyer = User::factory()->create();
        $order = $this->order($buyer, $status);
        $product = Product::create(['name' => 'Phone', 'slug' => 'phone', 'status' => 'active']);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'unit_price' => 100000, 'quantity' => 1, 'line_total' => 100000,
        ]);
        $this->actingAs($buyer);

        return [$order, $product];
    }

    public function test_guest_can_only_list_and_open_orders_in_the_current_session(): void
    {
        $mine = $this->order(null, 'pending');
        $other = $this->order(null, 'pending');
        $this->withSession(['guest_order_ids' => [$mine->id]]);
        $this->get(route('orders.index'))->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->getCollection()->modelKeys() === [$mine->id]);
        $this->get(route('checkout.success', $mine))->assertOk()
            ->assertViewHas('order', fn ($shown) => $shown->is($mine));
        $this->get(route('checkout.success', $other))->assertForbidden();
        $this->flushSession();
        $this->get(route('checkout.success', $mine))->assertForbidden();
    }

    public function test_authenticated_customer_cannot_use_guest_session_to_open_another_order(): void
    {
        $buyer = User::factory()->create();
        $order = $this->order($buyer);
        $this->withSession(['guest_order_ids' => [$order->id]])
            ->actingAs(User::factory()->create())->get(route('checkout.success', $order))->assertForbidden();
        $this->actingAs($buyer)->get(route('checkout.success', $order))->assertOk()
            ->assertViewHas('order', fn ($shown) => $shown->is($order));
    }

    public function test_duplicate_review_cannot_overwrite_original_rating_or_inflate_count(): void
    {
        [$order, $product] = $this->purchase();
        $form = route('orders.reviews.create', [$order, 'product_id' => $product->id]);
        $store = route('orders.reviews.store', $order);
        $this->get($form)->assertOk()->assertViewHas('product', fn ($p) => $p->is($product));
        $this->post($store, ['product_id' => $product->id, 'rating' => 4])->assertSessionHas('success');
        $this->get($form)->assertRedirect(route('orders.show', $order))->assertSessionHas('info');
        $this->post($store, ['product_id' => $product->id, 'rating' => 1])
            ->assertRedirect(route('orders.show', $order))->assertSessionHas('error');
        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseHas('reviews', ['order_id' => $order->id, 'product_id' => $product->id, 'rating' => 4]);
        $this->assertSame(1, (int) $product->refresh()->rating_count);
        $this->assertSame(4.0, (float) $product->rating_avg);
    }

    public function test_customer_cannot_review_a_product_outside_the_order(): void
    {
        [$order] = $this->purchase();
        $other = Product::create(['name' => 'Tablet', 'slug' => 'tablet', 'status' => 'active']);
        $this->get(route('orders.reviews.create', [$order, 'product_id' => $other->id]))->assertNotFound();
        $this->post(route('orders.reviews.store', $order), ['product_id' => $other->id, 'rating' => 5])
            ->assertNotFound();
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_shipping_order_cannot_be_reviewed_even_by_its_owner(): void
    {
        [$order, $product] = $this->purchase('shipping');
        $this->get(route('orders.reviews.create', [$order, 'product_id' => $product->id]))->assertForbidden();
        $this->post(route('orders.reviews.store', $order), ['product_id' => $product->id, 'rating' => 5])
            ->assertForbidden();
        $this->assertDatabaseCount('reviews', 0);
    }

    public static function invalidReviews(): array
    {
        return [
            'zero stars' => [0, '', 'rating'],
            'six stars' => [6, '', 'rating'],
            'fractional rating' => [3.5, '', 'rating'],
            'oversized comment' => [5, str_repeat('đ', 1001), 'comment'],
        ];
    }

    #[DataProvider('invalidReviews')]
    public function test_invalid_review_does_not_change_product_statistics(float|int $rating, string $comment, string $field): void
    {
        [$order, $product] = $this->purchase();
        $this->postJson(route('orders.reviews.store', $order), [
            'product_id' => $product->id, 'rating' => $rating, 'comment' => $comment,
        ])->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('reviews', 0);
        $this->assertSame(0, (int) $product->fresh()->rating_count);
    }

    private function signed(array $params): array
    {
        config(['vnpay.tmn_code' => 'TESTTMN', 'vnpay.hash_secret' => 'local-test-only']);
        $params['vnp_TmnCode'] = 'TESTTMN';
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params, '', '&'), config('vnpay.hash_secret'));

        return $params;
    }

    public function test_failed_ipn_repeated_before_shipping_never_adds_inventory(): void
    {
        $order = $this->order(null, 'pending', 'vnpay');
        $url = route('vnpay.ipn', $this->signed([
            'vnp_TxnRef' => (string) $order->id, 'vnp_Amount' => 10000000,
            'vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02',
        ]));
        $this->getJson($url)->assertOk()->assertJsonPath('RspCode', '00');
        $this->assertSame('pending', $order->fresh()->status);
        $this->getJson($url)->assertOk()->assertJsonPath('RspCode', '02');
        $this->assertSame('unpaid', $order->refresh()->payment_status);
        $this->assertSame('pending', $order->status);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_return_for_unknown_reference_does_not_touch_pending_order(): void
    {
        $order = $this->order(null, 'pending', 'vnpay');
        $this->get(route('vnpay.return', $this->signed([
            'vnp_TxnRef' => 'ORD-UNKNOWN', 'vnp_Amount' => 10000000,
            'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00',
        ])))->assertRedirect(route('cart.index'))->assertSessionHas('error');
        $this->assertSame('pending', $order->refresh()->status);
        $this->assertSame('unpaid', $order->payment_status);
    }
}
