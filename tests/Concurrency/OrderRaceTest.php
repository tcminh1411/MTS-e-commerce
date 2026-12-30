<?php

namespace Tests\Concurrency;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\CartService;
use App\Services\InventoryService;
use App\Services\OrderService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\OrderFixture;
use Tests\TestCase;

class OrderRaceTest extends TestCase
{
    use OrderFixture;

    private User $buyer;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('mts_isolated_test', DB::getDatabaseName());
        $this->assertSame(getenv('DB_CONTAINER'), DB::selectOne('SELECT @@hostname AS host')->host);
        $this->buyer = User::factory()->create();
        $this->other = User::factory()->create();
        $this->actingAs($this->buyer);
    }

    private function purchase(string $method = 'cod'): Order
    {
        return app(OrderService::class)->placeOrder(['payment_method' => $method] + $this->data, $this->item);
    }

    private function race(string $left, string $right, ?Order $order = null, int $successes = 1, array $extra = []): void
    {
        $workers = [];
        try {
            foreach ([$left, $right] as $n => $action) {
                $input = new InputStream;
                $payload = $extra + ['actor' => $n ? $this->other->id : $this->buyer->id, 'order' => $order?->id, 'warehouse' => $this->warehouse->id, 'data' => $this->data, 'item' => $this->item];
                $process = new Process([PHP_BINARY, base_path('tests/Concurrency/worker.php'), $action, json_encode($payload, JSON_THROW_ON_ERROR)], base_path());
                $process->setInput($input)->setTimeout(30)->start();
                $workers[] = [$process, $input];
            }
            foreach ($workers as [$worker]) {
                $ready = $worker->waitUntil(fn () => str_contains($worker->getOutput(), "READY\n"));
                $this->assertTrue($ready, $worker->getErrorOutput().$worker->getOutput());
            }
            foreach ($workers as [,$input]) {
                $input->write("GO\n");
                $input->close();
            }
            $results = [];
            foreach ($workers as [$worker]) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput().$worker->getOutput());
                $results[] = Str::after(trim($worker->getOutput()), "READY\n");
            }
            $this->assertSame($successes, count(array_filter($results, fn ($result) => str_starts_with($result, 'OK'))), implode("\n", $results));
            $this->artisan('inventory:check')->assertSuccessful();
        } finally {
            foreach ($workers as [$worker]) {
                $worker->stop(0);
            }
        }
    }

    private function balances(int $physical, int $held, int $moves = 0): void
    {
        $variant = $this->variant->fresh();
        $this->assertSame($physical, $variant->stock);
        $this->assertSame($physical, (int) $variant->balances()->sum('quantity'));
        $this->assertSame($held, $variant->reserved_stock);
        $this->assertSame($held, (int) DB::table('stock_reservations')->where('product_variant_id', $variant->id)->where('status', 'held')->sum('quantity'));
        $this->assertSame($moves, DB::table('stock_movements')->where('product_variant_id', $variant->id)->count());
    }

    public function test_last_unit(): void
    {
        $this->prepareCheckout(1);
        $this->race('buy', 'buy');
        $this->balances(1, 1);
    }

    public static function limits(): array
    {
        return [['usage_limit', 'buy'], ['usage_limit_per_user', 'personalCoupon']];
    }

    #[DataProvider('limits')]
    public function test_last_coupon(string $limit, string $action): void
    {
        $this->prepareCheckout();
        if ($limit === 'usage_limit_per_user') {
            $this->other = $this->buyer;
        }
        $coupon = Coupon::create(['code' => strtoupper(Str::random(8)), 'name' => 'Sale', 'type' => 'fixed', 'value' => 1000, 'is_active' => true, $limit => 1]);
        $this->data['coupon_code'] = $coupon->code;
        $this->race($action, $action);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, $coupon->usages()->count());
        $this->balances(3, 1);
    }

    public function test_same_intent(): void
    {
        $this->prepareCheckout();
        $key = bin2hex(random_bytes(32));
        $this->race('intent', 'intent', successes: 2, extra: ['actor' => $this->buyer->id, 'session' => Str::random(40), 'intent' => $key, 'id' => (string) Str::uuid()]);
        $this->assertSame(1, Order::whereUserId($this->buyer->id)->count());
        $this->assertDatabaseHas('checkout_submissions', ['intent_key' => $key, 'order_id' => Order::whereUserId($this->buyer->id)->sole()->id]);
        $this->balances(3, 1);
    }

    public function test_overlapping_refunds(): void
    {
        $this->prepareCheckout();
        $order = $this->purchase();
        $order->update(['status' => 'cancelled', 'payment_status' => 'paid']);
        DB::transaction(fn () => app(InventoryService::class)->releaseReservation(Order::lockForUpdate()->findOrFail($order->id)));
        $this->race('refund', 'refund', $order);
        $this->assertSame(70000, (int) DB::table('order_refunds')->where('order_id', $order->id)->sum('amount'));
        $this->assertSame('partially_refunded', $order->fresh()->payment_status);
        $this->balances(3, 0);
    }

    public function test_shipping_and_cancellation(): void
    {
        $this->prepareCheckout();
        $this->seed(RolePermissionSeeder::class);
        $this->buyer->assignRole('admin');
        $this->other->assignRole('admin');
        $order = $this->purchase();
        $order->update(['status' => 'confirmed']);
        $this->race('shipping', 'cancelled', $order);
        $status = $order->fresh()->status;
        $this->assertContains($status, ['shipping', 'cancelled']);
        $this->assertSame(2, $order->statusHistory()->count());
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'status' => $status === 'shipping' ? 'consumed' : 'released']);
        $this->balances($status === 'shipping' ? 2 : 3, 0, $status === 'shipping' ? 1 : 0);
    }

    public function test_checkout_and_adjustment(): void
    {
        $this->prepareCheckout(1);
        $this->race('buy', 'adjust');
        $held = Order::whereUserId($this->buyer->id)->count();
        $this->balances($held, $held, 1 - $held);
    }

    public function test_ipn_and_expiration(): void
    {
        $this->prepareCheckout();
        $order = $this->purchase('vnpay');
        $this->race('ipn', 'expire', $order, 2);
        $order->refresh();
        $this->assertContains([$order->status, $order->payment_status, $order->payments()->sole()->status], [['confirmed', 'paid', 'paid'], ['cancelled', 'unpaid', 'review']]);
        $this->balances(3, $order->status === 'confirmed' ? 1 : 0);
    }

    public static function repeats(): array
    {
        return [['deduct'], ['release']];
    }

    #[DataProvider('repeats')]
    public function test_repeated_stock_change(string $action): void
    {
        $this->prepareCheckout();
        $order = $this->purchase();
        $order->update(['status' => 'confirmed']);
        $other = $this->purchase();
        $this->race($action, $action, $order, 2);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $other->id, 'status' => 'held']);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'status' => $action === 'deduct' ? 'consumed' : 'released']);
        $this->balances($action === 'deduct' ? 2 : 3, 1, $action === 'deduct' ? 1 : 0);
    }

    public function test_opposite_cart_order(): void
    {
        $this->prepareCheckout(1);
        $second = $this->createVariant(1);
        foreach ([$this->buyer, $this->other] as $n => $user) {
            $this->actingAs($user);
            foreach ($n ? [$second, $this->variant] : [$this->variant, $second] as $v) {
                app(CartService::class)->add($v->product, $v, 1);
            }
        }
        $this->race('cart', 'cart');
        $this->balances(1, 1);
        $this->assertSame(1, $second->fresh()->reserved_stock);
        $this->assertSame(2, Order::whereIn('user_id', [$this->buyer->id, $this->other->id])->sole()->items()->count());
    }

    public function test_simultaneous_stock_notifications(): void
    {
        $this->prepareCheckout();
        $alert = StockAlert::create(['product_id' => $this->variant->product_id, 'variant_id' => $this->variant->id, 'email' => 'notify@example.test']);
        $this->race('alert', 'alert');
        $this->assertNotNull($alert->fresh()->notified_at);
    }

    public static function returns(): array
    {
        return [['returned', 1], ['restore', 2]];
    }

    #[DataProvider('returns')]
    public function test_repeated_returns(string $action, int $successes): void
    {
        $this->prepareCheckout();
        $order = $this->purchase();
        $order->update(['status' => 'confirmed', 'payment_status' => 'paid']);
        app(InventoryService::class)->deduct($order, $this->warehouse->id);
        $order->update(['status' => 'shipping']);
        if ($action === 'returned') {
            $order->update(['status' => 'completed']);
            $request = $order->returnRequest()->create(['reason' => 'Test return', 'status' => 'approved', 'refund_amount' => 70000, 'refund_method' => 'cash']);
        }
        $this->race($action, $action, $order, $successes);
        $this->balances(3,0,2);
        if ($action === 'returned') {
            $this->assertSame('refunded',$request->fresh()->status);
            $this->assertSame(1,DB::table('order_refunds')->where('order_id',$order->id)->count());
        }
    }
}
