<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Notifications\AdminActivityNotification;
use App\Services\CartService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\OrderFixture;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use OrderFixture, RefreshDatabase;

    private User $admin;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        config(['vnpay.tmn_code' => 'TESTTMN', 'vnpay.hash_secret' => 'TESTSECRET', 'vnpay.url' => 'https://example.test/pay', 'vnpay.return_url' => 'https://example.test/return']);
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create()->assignRole('admin');
        $this->buyer = User::factory()->create();
        $this->prepareCheckout();
        $this->withSession([])->withCookie(config('session.cookie'), session()->getId());
    }

    private function checkout(string $method = 'cod', ?Coupon $coupon = null, int $add = 1): Order
    {
        $this->actingAs($this->buyer);
        if ($add) {
            app(CartService::class)->add($this->variant->product, $this->variant, $add);
        }
        $quote = $this->get(route('checkout.index'))->assertOk()->viewData('quoteId');
        if ($coupon) {
            $quote = $this->withCredentials()->postJson(route('checkout.check-coupon'), ['quote_id' => $quote, 'coupon_code' => $coupon->code])
                ->assertOk()->assertJsonPath('ok', true)->json('quote_id');
        }
        $payload = ['quote_id' => $quote, 'payment_method' => $method, 'coupon_code' => $coupon?->code, 'total' => 1] + $this->data;
        $this->post(route('checkout.place'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame('pending', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame($order->subtotal - $order->discount_amount + $order->shipping_fee, $order->total);
        $this->assertSame($order->subtotal, $order->items()->sole()->line_total);
        $this->assertSame(1, $order->statusHistory()->count());
        $this->assertDatabaseCount('checkout_submissions', 1);
        $this->assertDatabaseCount('payment_transactions', $method === 'cod' ? 0 : 1);
        $this->assertDatabaseCount('coupon_usages', $coupon ? 1 : 0);
        Notification::assertSentToTimes($this->admin, AdminActivityNotification::class, 1);
        $this->stock(3, $order->items()->sole()->quantity, 0, 'held');

        return $order;
    }

    private function stock(int $physical, int $held, int $moves, string $status): void
    {
        $v = $this->variant->fresh();
        $this->assertSame($physical, $v->stock);
        $this->assertSame($physical, $v->balances()->sole()->quantity);
        $this->assertSame($held, $v->reserved_stock);
        $this->assertSame($physical - $held, $v->available_stock);
        $this->assertDatabaseCount('stock_reservations', 1);
        $this->assertDatabaseHas('stock_reservations', ['product_variant_id' => $v->id, 'warehouse_id' => $this->warehouse->id, 'status' => $status]);
        $this->assertDatabaseCount('stock_movements', $moves);
        $this->artisan('inventory:check')->assertSuccessful();
    }

    private function ship(Order $order): void
    {
        $this->actingAs($this->admin);
        $url = route('admin.orders.updateStatus', $order);
        if ($order->fresh()->status === 'pending') {
            $this->patch($url, ['to_status' => 'confirmed'])->assertSessionHasNoErrors();
        }
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->stock(3, 1, 0, 'held');
        $this->patch($url, ['to_status' => 'shipping', 'warehouse_id' => $this->warehouse->id])->assertSessionHasNoErrors();
        $this->assertSame('shipping', $order->fresh()->status);
        $this->assertSame(40000, (int) $order->items()->sole()->unit_cost);
        $this->stock(2, 0, 1, 'consumed');
    }

    private function complete(Order $order): void
    {
        $this->ship($order);
        $this->actingAs($this->buyer)->patch(route('orders.confirm-received', $order))->assertSessionHasNoErrors();
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(1, $this->variant->product->fresh()->sold_count);
        $this->actingAs($this->admin);
        if ($order->payment_method === 'cod') {
            $this->assertTrue($order->fresh()->awaitingCod());
            $this->get(route('admin.dashboard'))->assertViewHas('totalRevenue', 0);
            $url = route('admin.orders.updatePaymentStatus', $order);
            $this->patch($url, ['payment_status' => 'paid'])->assertSessionHas('success');
            $this->patch($url, ['payment_status' => 'paid'])->assertSessionHas('error');
            $this->assertSame(5, $order->statusHistory()->count());
        }
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->get(route('admin.dashboard'))->assertViewHas('totalRevenue', $order->total)
            ->assertViewHas('totalProductsSold', 1)->assertViewHas('totalProfit', $order->total - 40000);
    }

    public function test_cod_through_collection_and_multiple_refunds_without_inventory_return(): void
    {
        $order = $this->checkout();
        $this->complete($order);
        foreach ([30000, 20000, 60000] as $i => $amount) {
            $data = ['amount' => $amount, 'reference' => 'RF-'.$i, 'reason' => 'Điều chỉnh giá', 'confirmed' => 1];
            $url = route('admin.orders.refund', $order);
            $this->post($url, $data)->assertSessionHas('success');
            $this->post($url, $data)->assertSessionHas('error');
            $this->assertDatabaseCount('order_refunds', $i + 1);
            $this->assertSame($i === 2 ? 'refunded' : 'partially_refunded', $order->fresh()->payment_status);
            $this->get(route('admin.dashboard'))->assertViewHas('totalRevenue', [80000, 60000, 0][$i]);
            $this->stock(2, 0, 1, 'consumed');
        }
    }

    public function test_return_notification_and_stock_only_follow_committed_actions(): void
    {
        $order = $this->checkout();
        $this->complete($order);
        $this->actingAs($this->buyer);
        $url = route('orders.return.store', $order);
        $payload = ['reason' => 'Muốn trả lại sản phẩm'];
        Notification::fake();
        DB::beginTransaction();
        try {
            $this->post($url, $payload)->assertSessionHas('success');
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('return_requests', 0);
        Notification::assertNothingSent();
        $this->post($url, $payload)->assertSessionHas('success');
        $this->post($url, $payload)->assertSessionHas('error');
        $return = $order->returnRequest()->sole();
        Notification::assertSentTo($this->admin, AdminActivityNotification::class, fn ($n) => $n->url === route('admin.orders.returns.show', $return));
        Notification::assertSentToTimes($this->admin, AdminActivityNotification::class, 1);
        $this->actingAs($this->admin)->patch(route('admin.orders.returns.approve', $return), ['refund_amount' => $order->total, 'refund_method' => 'cash'])->assertSessionHas('success');
        $this->stock(2, 0, 1, 'consumed');
        $url = route('admin.orders.returns.markRefunded', $return);
        $this->patch($url, ['returned_to_stock' => 1])->assertSessionHas('success');
        $this->patch($url, ['returned_to_stock' => 1])->assertSessionHas('error');
        $this->assertSame('refunded', $return->fresh()->status);
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertDatabaseCount('order_refunds', 1);
        $this->stock(3, 0, 2, 'consumed');
        $this->get(route('admin.dashboard'))->assertViewHas('totalRevenue', 0);
    }

    private function ipn(PaymentTransaction $tx, bool $success = true, string $expected = '00'): void
    {
        $params = ['vnp_TmnCode' => 'TESTTMN', 'vnp_TxnRef' => $tx->reference, 'vnp_TransactionNo' => (string) $tx->id, 'vnp_Amount' => $tx->amount * 100, 'vnp_ResponseCode' => $success ? '00' : '24', 'vnp_TransactionStatus' => $success ? '00' : '02'];
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params), 'TESTSECRET');
        $this->getJson(route('vnpay.ipn', $params))->assertJsonPath('RspCode', $expected);
    }

    public function test_retry_success_then_second_payment_preserves_new_cart_units_and_counts_sale_once(): void
    {
        $order = $this->checkout('vnpay');
        $first = $order->payments()->sole();
        $this->ipn($first, false);
        $this->assertSame('failed', $first->fresh()->status);
        $this->travel(2)->minutes();
        $this->post(route('vnpay.retry', $order))->assertRedirect();
        $retry = $order->payments()->latest('id')->firstOrFail();
        $this->assertTrue($first->expires_at->equalTo($retry->expires_at));
        $this->stock(3, 1, 0, 'held');
        $cart = app(CartService::class);
        $cart->add($this->variant->product, $this->variant, 1);
        $second = $this->createVariant(1);
        $cart->add($second->product, $second, 1);
        $this->ipn($retry);
        $this->ipn($first);
        $this->ipn($first, true, '02');
        $this->assertSame('review', $first->fresh()->status);
        $this->assertSame('paid', $retry->fresh()->status);
        $this->assertDatabaseCount('cart_items', 2);
        foreach ([$this->variant, $second] as $v) {
            $this->assertDatabaseHas('cart_items', ['variant_id' => $v->id, 'quantity' => 1]);
        }
        $this->assertSame(3, $order->statusHistory()->count());
        $this->complete($order);
        $this->stock(2, 0, 1, 'consumed');
    }

    public function test_guest_login_merges_cart_and_preserves_coupon_usage_on_cancellation(): void
    {
        $cart = app(CartService::class);
        $this->actingAs($this->buyer);
        $cart->add($this->variant->product, $this->variant, 1);
        auth()->logout();
        $cart->add($this->variant->product, $this->variant, 1);
        auth()->login($this->buyer);
        $this->assertSame(2, (int) $cart->current()->items()->sole()->quantity);
        $this->assertDatabaseCount('carts', 1);
        $this->withCookie(config('session.cookie'), session()->getId());
        $coupon = Coupon::create(['code' => 'OFF', 'name' => 'Sale', 'type' => 'percent', 'value' => 15, 'max_discount_amount' => 25000, 'is_active' => true]);
        $order = $this->checkout('cod', $coupon, 0);
        $this->assertSame(185000, $order->total);
        $this->post(route('orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, $coupon->usages()->count());
        $this->stock(3, 0, 0, 'released');
    }

    public function test_fractional_catalog_price_uses_the_same_whole_vnd_unit_on_every_line_and_payment(): void
    {
        $this->variant->update(['price' => 100000.75]);
        $order = $this->checkout('vnpay', add: 2);
        $line = $order->items()->sole();
        $this->assertSame(100001, $line->unit_price);
        $this->assertSame($line->quantity * $line->unit_price, $line->line_total);
        $this->assertSame(200002, $order->subtotal);
        $this->assertSame(210002, $order->payments()->sole()->amount);
        $this->assertStringContainsString('210.002', view('pdf.invoice', compact('order'))->render());
    }

    public function test_expired_coupon_order_keeps_one_usage_and_late_ipn_only_creates_review(): void
    {
        $coupon = Coupon::create(['code' => 'SAVE', 'name' => 'Sale', 'type' => 'fixed', 'value' => 10001, 'is_active' => true]);
        $order = $this->checkout('vnpay', $coupon);
        $tx = $order->payments()->sole();
        $this->ipn($tx, false);
        $this->assertSame(99999, $tx->amount);
        $this->post(route('vnpay.retry', $order))->assertRedirect();
        $this->travel(16)->minutes();
        $this->artisan('vnpay:expire')->assertSuccessful();
        $this->stock(3, 0, 0, 'released');
        $this->ipn($tx);
        $this->ipn($tx, true, '02');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('review', $tx->fresh()->status);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseCount('coupon_usages', 1);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseCount('payment_transactions', 2);
        $this->assertSame(3, $order->statusHistory()->count());
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertViewHas('totalRevenue', 0);
        $this->stock(3, 0, 0, 'released');
    }

    public function test_staff_permissions_and_shipping_cancellation_do_not_imply_refund(): void
    {
        $staff = User::factory()->create()->assignRole('staff');
        $warehouse = User::factory()->create()->assignRole('warehouse');
        $order = $this->checkout('vnpay');
        $this->ipn($order->payments()->sole());
        Notification::assertNotSentTo($warehouse, AdminActivityNotification::class);
        Notification::assertSentToTimes($staff, AdminActivityNotification::class, 1);
        $this->actingAs($warehouse)->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('orders.invoice', $order))->assertForbidden();
        $this->get(route('admin.orders.invoice', $order))->assertForbidden();
        $this->get(route('admin.orders.show', $order))->assertForbidden();
        $url = route('admin.orders.updateStatus', $order);
        $this->patch($url, ['to_status' => 'shipping', 'warehouse_id' => $this->warehouse->id])->assertForbidden();
        $this->actingAs($staff)->post(route('admin.orders.refund', $order), [])->assertForbidden();
        $this->patch(route('admin.orders.updatePaymentStatus', $order), ['payment_status' => 'paid'])->assertForbidden();
        $this->patch($url,['to_status' => 'cancelled', 'cancellation_reason' => 'Khách từ chối'])->assertForbidden();
        $this->ship($order);
        $cancel = ['to_status' => 'cancelled', 'cancellation_reason' => 'Khách từ chối'];
        $this->patch($url,$cancel)->assertSessionHasErrors('returned_to_stock');
        $this->stock(2,0,1,'consumed');
        $this->patch($url,$cancel + ['returned_to_stock' => 1])->assertSessionHas('success');
        $this->assertSame('paid',$order->fresh()->payment_status);
        $this->assertSame('cancelled',$order->fresh()->status);
        $this->assertDatabaseCount('order_refunds',0);
        $this->stock(3,0,2,'consumed');
    }
}
