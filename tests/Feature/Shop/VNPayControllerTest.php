<?php

namespace Tests\Feature\Shop;

use App\Models\Cart;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Tests\TestCase;

class VNPayControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Config::set('vnpay', [
            'tmn_code' => 'TESTTMN',
            'hash_secret' => 'TESTSECRET',
            'url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'return_url' => 'https://example.test/vnpay/return',
            'ipn_url' => 'https://example.test/vnpay/ipn',
            'locale' => 'vn',
            'version' => '2.1.0',
            'command' => 'pay',
            'order_type' => 'other',
            'curr_code' => 'VND',
        ]);
    }

    public function test_return_with_invalid_signature_redirects_with_error(): void
    {
        $this->get(route('vnpay.return', [
            'vnp_TxnRef' => 'ORD-1',
            'vnp_SecureHash' => 'deadbeef',
        ]))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error');
    }

    public function test_return_success_waits_for_ipn(): void
    {
        $order = $this->makeOrder(total: 100000);

        $params = [
            'vnp_TxnRef' => (string) $order->getKey(),
            'vnp_Amount' => 100000 * 100,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ];
        $params['vnp_TmnCode'] = 'TESTTMN';
        $params['vnp_SecureHash'] = $this->sign($params);

        $this->withSession(['guest_order_ids' => [$order->id]])
            ->get(route('vnpay.return', $params))->assertOk()->assertSee('Đang chờ VNPay');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_return_failure_preserves_order_and_stock(): void
    {
        [$order, $variant, $warehouse] = $this->makeOrderWithStockDeducted(qty: 2);

        $params = [
            'vnp_TxnRef' => (string) $order->id,
            'vnp_Amount' => $order->total * 100,
            'vnp_ResponseCode' => '24',
            'vnp_TransactionStatus' => '02',
        ];
        $params['vnp_TmnCode'] = 'TESTTMN';
        $params['vnp_SecureHash'] = $this->sign($params);

        $this->withSession(['guest_order_ids' => [$order->id]])
            ->get(route('vnpay.return', $params))->assertOk();
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(8, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'product_variant_id' => $variant->id, 'type' => 'return',
        ]);
    }

    public function test_ipn_with_invalid_signature_returns_97(): void
    {
        $this->getJson(route('vnpay.ipn', [
            'vnp_TxnRef' => 'ORD-X',
            'vnp_SecureHash' => 'bad',
        ]))
            ->assertOk()
            ->assertJson(['RspCode' => '97']);
    }

    public function test_ipn_order_not_found_returns_01(): void
    {
        $params = [
            'vnp_TxnRef' => 'NO-SUCH-ORDER',
            'vnp_Amount' => 100000,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ];
        $params['vnp_TmnCode'] = 'TESTTMN';
        $params['vnp_SecureHash'] = $this->sign($params);

        $this->getJson(route('vnpay.ipn', $params))
            ->assertOk()
            ->assertJson(['RspCode' => '01']);
    }

    public function test_ipn_amount_mismatch_returns_04(): void
    {
        $order = $this->makeOrder(total: 100000);
        $params = [
            'vnp_TxnRef' => (string) $order->id,
            'vnp_Amount' => 999,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ];
        $params['vnp_TmnCode'] = 'TESTTMN';
        $params['vnp_SecureHash'] = $this->sign($params);

        $this->getJson(route('vnpay.ipn', $params))
            ->assertOk()
            ->assertJson(['RspCode' => '04']);
    }

    public function test_ipn_success_marks_order_paid(): void
    {
        $order = $this->makeOrder(total: 100000);
        $params = [
            'vnp_TxnRef' => (string) $order->getKey(),
            'vnp_Amount' => 100000 * 100,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ];
        $params['vnp_TmnCode'] = 'TESTTMN';
        $params['vnp_SecureHash'] = $this->sign($params);

        $this->getJson(route('vnpay.ipn', $params))
            ->assertOk()
            ->assertJson(['RspCode' => '00']);

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_ipn_idempotent_when_already_paid(): void
    {
        $order = $this->makeOrder(total: 100000, paid: true);
        $params = [
            'vnp_TxnRef' => (string) $order->id,
            'vnp_Amount' => 100000 * 100,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ];
        $params['vnp_TmnCode'] = 'TESTTMN';
        $params['vnp_SecureHash'] = $this->sign($params);

        $this->getJson(route('vnpay.ipn', $params))
            ->assertOk()
            ->assertJson(['RspCode' => '02']);
    }

    private function attempt(Order $order)
    {
        return $order->payments()->create([
            'reference' => (string) Str::ulid(), 'amount' => $order->total,
            'expires_at' => now()->addMinutes(15),
        ]);
    }

    private function signedPayload($tx, array $changes = []): array
    {
        $params = $changes + [
            'vnp_TmnCode' => 'TESTTMN', 'vnp_TxnRef' => $tx->reference,
            'vnp_Amount' => $tx->amount * 100, 'vnp_TransactionNo' => (string) $tx->id,
            'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00',
        ];
        $params['vnp_SecureHash'] = $this->sign($params);

        return $params;
    }

    public function test_repeated_ipn_and_late_failure_do_not_reverse_payment(): void
    {
        $order = $this->makeOrder();
        $tx = $this->attempt($order);
        $url = route('vnpay.ipn', $this->signedPayload($tx));
        $this->getJson($url)->assertJsonPath('RspCode', '00');
        $this->getJson($url)->assertJsonPath('RspCode', '02');
        $failure = $this->signedPayload($tx, ['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02']);
        $this->getJson(route('vnpay.ipn', $failure))->assertJsonPath('RspCode', '02');
        $this->withSession(['guest_order_ids' => [$order->id]])
            ->get(route('vnpay.return', $failure))->assertOk()->assertSee('Thanh toán thành công');
        $this->assertSame('paid', $tx->fresh()->status);
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(1, $order->statusHistory()->count());
    }

    public function test_late_payment_is_recorded_once_for_cancelled_and_refunded_orders(): void
    {
        foreach ([['cancelled', 'unpaid'], ['completed', 'refunded'], ['completed', 'partially_refunded']] as [$status, $payment]) {
            $order = $this->makeOrder();
            $order->update(['status' => $status, 'payment_status' => $payment]);
            $tx = $this->attempt($order);
            $url = route('vnpay.ipn', $this->signedPayload($tx));
            $this->getJson($url)->assertJsonPath('RspCode', '00');
            $this->getJson($url)->assertJsonPath('RspCode', '02');
            $this->assertSame('review', $tx->fresh()->status);
            $this->assertSame($status, $order->fresh()->status);
            $this->assertSame($payment, $order->fresh()->payment_status);
            $this->assertSame(1, $order->statusHistory()->count());
        }
    }

    public function test_payment_does_not_regress_fulfillment(): void
    {
        foreach (['shipping', 'completed'] as $status) {
            $order = $this->makeOrder();
            $order->update(['status' => $status]);
            $this->getJson(route('vnpay.ipn', $this->signedPayload($this->attempt($order))))->assertJsonPath('RspCode', '00');
            $this->assertSame($status, $order->fresh()->status);
            $this->assertSame('paid', $order->fresh()->payment_status);
        }
    }

    public function test_retry_requires_buyer_and_confirmed_failure_and_keeps_deadline(): void
    {
        $order = $this->makeOrder();
        $tx = $this->attempt($order);
        $retry = route('vnpay.retry', $order);
        $status = route('vnpay.status', $order);
        $this->post($retry)->assertForbidden();
        $this->getJson($status)->assertForbidden();
        $this->withSession(['guest_order_ids' => [$order->id]]);
        $this->post($retry)->assertStatus(409);
        $this->getJson($status)->assertJsonPath('state', 'waiting');
        $this->getJson(route('vnpay.ipn', $this->signedPayload($tx, [
            'vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02',
        ])))->assertJsonPath('RspCode', '00');
        $this->getJson($status)->assertJsonPath('state', 'failed');
        $this->travel(3)->minutes();
        $response = $this->post($retry)->assertRedirect();
        $new = $order->payments()->latest('id')->first();
        $this->assertNotSame($tx->reference, $new->reference);
        $this->assertStringContainsString($new->reference, $response->headers->get('Location'));
        $this->assertTrue($new->expires_at->eq($tx->fresh()->expires_at));
        $this->post($retry)->assertStatus(409);
        $this->getJson(route('vnpay.ipn', $this->signedPayload($new)))->assertJsonPath('RspCode', '00');
        $this->getJson(route('vnpay.ipn', $this->signedPayload($tx)))->assertJsonPath('RspCode', '00');
        $this->assertSame('review', $tx->fresh()->status);
        $this->assertSame('paid', $new->fresh()->status);
    }

    public function test_deadline_and_late_ipn_are_safe_even_if_scheduler_is_delayed(): void
    {
        $a = $this->makeOrder();
        $b = $this->makeOrder();
        $this->attempt($a);
        $tx = $this->attempt($b);
        $this->travel(14)->minutes();
        $this->artisan('vnpay:expire')->assertSuccessful();
        $this->assertSame('pending', $a->fresh()->status);
        $this->travel(2)->minutes();
        $this->getJson(route('vnpay.ipn', $this->signedPayload($tx)))->assertJsonPath('RspCode', '00');
        $this->assertSame('review', $tx->fresh()->status);
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->artisan('vnpay:expire')->assertSuccessful();
        $this->artisan('vnpay:expire')->assertSuccessful();
        $this->assertSame('cancelled', $a->fresh()->status);
        $this->assertSame(1, $a->statusHistory()->count());
    }

    public function test_wrong_merchant_is_rejected(): void
    {
        $order = $this->makeOrder();
        $this->getJson(route('vnpay.ipn', $this->signedPayload($this->attempt($order), [
            'vnp_TmnCode' => 'OTHER',
        ])))->assertJsonPath('RspCode', '97');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_buy_now_preserves_cart_and_cart_payment_only_removes_purchased_units(): void
    {
        [$order, $variant] = $this->makeOrderWithStockDeducted(2);
        $cart = Cart::create(['session_token' => (string) Str::uuid(), 'currency' => 'VND']);
        $row = $cart->items()->create([
            'product_id' => $variant->product_id, 'variant_id' => $variant->id,
            'quantity' => 2, 'unit_price' => 50000,
        ]);
        $this->withSession(['guest_cart_token' => $cart->session_token]);
        $buyNow = $this->attempt($this->makeOrder());
        $this->getJson(route('vnpay.ipn', $this->signedPayload($buyNow)))->assertJsonPath('RspCode', '00');
        $this->assertSame(2, $row->fresh()->quantity);
        $tx = $this->attempt($order);
        $tx->update(['cart_snapshot' => [$row->only(['id', 'cart_id', 'variant_id', 'quantity'])]]);
        $row->increment('quantity');
        $url = route('vnpay.ipn', $this->signedPayload($tx));
        $this->getJson($url)->assertJsonPath('RspCode', '00');
        $this->getJson($url)->assertJsonPath('RspCode', '02');
        $this->assertSame(1, $row->fresh()->quantity);
    }

    public function test_unfinished_or_reversed_transaction_does_not_enable_retry(): void
    {
        $order = $this->makeOrder();
        $tx = $this->attempt($order);
        foreach (['01', '04'] as $status) {
            $this->getJson(route('vnpay.ipn', $this->signedPayload($tx, [
                'vnp_ResponseCode' => '99', 'vnp_TransactionStatus' => $status,
            ])))->assertJsonPath('RspCode', '00');
            $this->assertFalse($tx->fresh()->retryable($order));
        }
    }

    private function makeOrder(int $total = 100000, bool $paid = false): Order
    {
        return Order::create([
            'order_number' => 'ORD-'.Str::upper(Str::random(10)),
            'status' => $paid ? 'confirmed' : 'pending',
            'payment_status' => $paid ? 'paid' : 'unpaid',
            'payment_method' => 'vnpay',
            'subtotal' => $total,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total' => $total,
            'shipping_rate_name' => 'Std',
            'recipient_name' => 'X',
            'recipient_phone' => '0900000000',
            'shipping_address' => 'X',
            'placed_at' => now(),
        ]);
    }

    private function makeOrderWithStockDeducted(int $qty): array
    {
        $warehouse = Warehouse::create(['name' => 'W', 'code' => 'W', 'is_active' => true]);
        $product = Product::create([
            'name' => 'P', 'slug' => 'p-'.Str::random(6), 'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.Str::upper(Str::random(6)),
            'name' => 'D', 'is_default' => true, 'stock' => 8, 'status' => 'active',
        ]);
        $inventory = Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 8,
        ]);
        $order = $this->makeOrder(total: 100000);
        $order->update(['status' => 'confirmed']);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => 'D',
            'quantity' => $qty,
            'unit_price' => 50000,
            'line_total' => 50000 * $qty,
        ]);
        StockMovement::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'type' => 'out',
            'quantity' => -$qty,
            'stock_before' => 10,
            'stock_after' => 8,
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);

        return [$order->fresh('items'), $variant, $warehouse];
    }

    private function sign(array $params): string
    {
        $params = array_filter(
            $params,
            fn ($k) => str_starts_with($k, 'vnp_'),
            ARRAY_FILTER_USE_KEY
        );
        ksort($params);
        $hashData = '';
        $i = 0;
        foreach ($params as $k => $v) {
            if ($i === 1) {
                $hashData .= '&'.urlencode($k).'='.urlencode($v);
            } else {
                $hashData .= urlencode($k).'='.urlencode($v);
                $i = 1;
            }
        }

        return hash_hmac('sha512', $hashData, config('vnpay.hash_secret'));
    }
}
