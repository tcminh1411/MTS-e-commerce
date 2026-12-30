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

}
