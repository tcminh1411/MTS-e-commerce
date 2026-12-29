<?php

namespace Tests\Feature\Services;

use App\Models\ImportReceipt;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\StockAlert;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\CartService;
use App\Services\ImportReceiptService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\VNPayPayments;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class StockReservationTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $variant;

    private Warehouse $warehouse;

    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->actingAs(User::factory()->create());
        $product = Product::create(['name' => 'Phone', 'slug' => 'phone', 'price' => 100000, 'status' => 'active']);
        $this->variant = $product->variants()->create(['name' => 'Blue', 'sku' => 'BLUE', 'stock' => 3, 'price' => 100000, 'status' => 'active']);
        $this->warehouse = Warehouse::create(['code' => 'A', 'name' => 'A', 'is_active' => true]);
        $this->warehouse->inventories()->create(['product_variant_id' => $this->variant->id, 'quantity' => 3]);
        $zone = ShippingZone::create(['name' => 'Local', 'code' => 'LOCAL', 'provinces' => ['TP. Hồ Chí Minh'], 'is_active' => true]);
        $rate = $zone->rates()->create(['name' => 'Fast', 'fee' => 10000, 'is_active' => true]);
        $this->data = ['recipient_name' => 'An', 'recipient_phone' => '0901234567', 'shipping_address' => '23 Hoa', 'province' => 'TP. Hồ Chí Minh', 'shipping_rate_id' => $rate->id, 'payment_method' => 'cod'];
    }

    private function buy(int $qty = 2, string $method = 'cod'): Order
    {
        return app(OrderService::class)->placeOrder(['payment_method' => $method] + $this->data, [
            'product_id' => $this->variant->product_id, 'variant_id' => $this->variant->id, 'quantity' => $qty,
        ]);
    }

    private function assertStock(int $physical, int $held, int $movements = 0): void
    {
        $variant = $this->variant->fresh();
        $this->assertSame($physical, $variant->stock);
        $this->assertSame($physical, (int) $variant->balances()->sum('quantity'));
        $this->assertSame($held, $variant->reserved_stock);
        $this->assertSame($physical - $held, $variant->available_stock);
        $this->assertDatabaseCount('stock_movements', $movements);
    }

    private function asAdmin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    public function test_only_checkout_reserves_and_customer_cancellation_releases_once(): void
    {
        $cart = app(CartService::class);
        $cart->add($this->variant->product, $this->variant, 2);
        $this->assertStock(3, 0);
        $order = app(OrderService::class)->placeOrder($this->data);
        $this->assertStock(3, 2);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'warehouse_id' => $this->warehouse->id, 'quantity' => 2, 'status' => 'held']);
        $this->post(route('orders.cancel', $order))->assertSessionHasNoErrors();
        $this->post(route('orders.cancel', $order));
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertStock(3, 0);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'status' => 'released']);
        $this->buy(3);
        $this->assertStock(3, 3);
    }

    public function test_second_buyer_cannot_oversell_but_can_take_last_available_unit(): void
    {
        $this->buy();
        $this->actingAs(User::factory()->create());
        try {
            $this->buy();
            $this->fail('Oversold');
        } catch (RuntimeException $e) {
            $this->assertSame('Tồn kho không đủ cho số lượng đã chọn.', $e->getMessage());
        }
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('stock_reservations', 1);
        $this->buy(1);
        $this->assertStock(3, 3);
    }

    public function test_no_single_warehouse_rolls_back_entire_cart(): void
    {
        $other = Warehouse::create(['code' => 'B', 'name' => 'B', 'is_active' => true]);
        $red = $this->variant->product->variants()->create(['sku' => 'RED', 'name' => 'Red', 'stock' => 2, 'price' => 100000, 'status' => 'active']);
        $other->inventories()->create(['product_variant_id' => $red->id, 'quantity' => 2]);
        $cart = app(CartService::class);
        foreach ([$this->variant, $red] as $variant) {
            $cart->add($variant->product, $variant, 1);
        }
        try {
            app(OrderService::class)->placeOrder($this->data);
            $this->fail('Cannot split a shipment');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Không có kho nào đủ hàng', $e->getMessage());
        }
        $this->assertStock(3, 0);
        $this->assertSame(0, $red->fresh()->reserved_stock);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('stock_reservations', 0);
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_confirmation_keeps_stock_and_shipping_consumes_only_its_own_hold(): void
    {
        $order = $this->buy();
        $other = $this->buy(1);
        $this->asAdmin();
        $url = route('admin.orders.updateStatus', $order);
        $this->patch($url, ['to_status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->assertStock(3, 3);
        $this->patch($url, ['to_status' => 'shipping', 'warehouse_id' => $this->warehouse->id])->assertSessionHasNoErrors();
        $this->assertSame('shipping', $order->fresh()->status);
        app(InventoryService::class)->deduct($order, $this->warehouse->id);
        $this->assertStock(1, 1, 1);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'status' => 'consumed']);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $other->id, 'status' => 'held']);
        $this->patch($url, ['to_status' => 'cancelled', 'returned_to_stock' => 1, 'cancellation_reason' => 'Khách trả đủ hàng'])->assertSessionHasNoErrors();
        $this->assertStock(3, 1, 2);
    }

    public function test_shipping_cannot_take_another_orders_warehouse_hold(): void
    {
        $second = Warehouse::create(['code' => 'B', 'name' => 'B', 'is_active' => true]);
        $second->inventories()->create(['product_variant_id' => $this->variant->id, 'quantity' => 2]);
        $this->variant->update(['stock' => 5]);
        $this->buy(3);
        $order = $this->buy(2);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'warehouse_id' => $second->id]);
        $service = app(InventoryService::class);
        $this->assertSame([$second->id], $service->availableShippingWarehouseIds($order, Warehouse::all()));
        try {
            $service->deduct($order, $this->warehouse->id);
            $this->fail('Other hold violated');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('warehouse_id', $e->errors());
        }
        $this->assertStock(5, 5);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'status' => 'held']);
        $this->asAdmin();
        $url = route('admin.orders.updateStatus', $order);
        $this->patch($url, ['to_status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->patch($url, ['to_status' => 'cancelled', 'cancellation_reason' => 'Khách không nhận hàng'])->assertSessionHasNoErrors();
        $this->assertStock(5, 3);
    }

    public function test_vnpay_failed_attempt_keeps_hold_until_expiry_then_late_success_is_reviewed(): void
    {
        $order = $this->buy(3, 'vnpay');
        $payments = app(VNPayPayments::class);
        $params = ['vnp_TxnRef' => $order->payments()->sole()->reference, 'vnp_Amount' => (string) ($order->total * 100)];
        $payments->receive($order, $params + ['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02']);
        $this->travel(14)->minutes();
        $this->artisan('vnpay:expire')->assertSuccessful();
        $this->assertStock(3, 3);
        $this->travel(1)->minute();
        $this->artisan('vnpay:expire')->assertSuccessful();
        $this->artisan('vnpay:expire')->assertSuccessful();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertStock(3, 0);
        $this->buy(3);
        $payments->receive($order, $params + ['vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00']);
        $this->assertSame('review', $order->payments()->sole()->status);
        $this->assertStock(3, 3);
    }

    public function test_paid_vnpay_hold_survives_expiry_and_duplicate_ipn(): void
    {
        $order = $this->buy(3, 'vnpay');
        $payments = app(VNPayPayments::class);
        $params = ['vnp_TxnRef' => $order->payments()->sole()->reference, 'vnp_Amount' => (string) ($order->total * 100), 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00'];
        $this->assertSame('00', $payments->receive($order, $params));
        $this->assertSame('02', $payments->receive($order, $params));
        $this->travel(16)->minutes();
        $payments->expire($order->id);
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertStock(3, 3);
    }

    public function test_adjustments_cannot_reduce_stock_below_active_holds(): void
    {
        $this->buy(2);
        foreach (['out' => 2, 'adjust' => 1] as $type => $qty) {
            try {
                app(InventoryService::class)->adjustBatch($this->warehouse->id, [['id' => $this->variant->id, 'quantity' => $qty]], $type, 'Kiểm kê', (string) Str::uuid());
                $this->fail('Adjustment reduced held stock');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('quantity', $e->errors());
            }
            $this->assertStock(3, 2);
        }
    }

    public function test_receipt_reversal_cannot_remove_a_held_unit(): void
    {
        $receipt = ImportReceipt::create([
            'code' => 'IN-001', 'supplier_id' => Supplier::create(['name' => 'Supplier'])->id,
            'warehouse_id' => $this->warehouse->id, 'status' => ImportReceipt::STATUS_DRAFT,
        ]);
        $receipt->details()->create([
            'product_variant_id' => $this->variant->id, 'product_name' => 'Phone', 'sku' => 'BLUE',
            'quantity' => 2, 'unit_cost' => 10000,
        ]);
        $service = app(ImportReceiptService::class);
        $receipt = $service->confirm($receipt, auth()->user());
        $this->assertTrue($service->canCancel($receipt));
        $order = $this->buy(4);
        $this->assertFalse($service->canCancel($receipt));
        try {
            $service->cancel($receipt, auth()->user(), 'Kiểm tra');
            $this->fail('Receipt cancellation removed reserved stock');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('details', $e->errors());
        }
        $this->assertTrue($receipt->fresh()->isCompleted());
        $this->assertStock(5, 4, 1);
        $this->post(route('orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertTrue($service->canCancel($receipt->fresh()));
        $service->cancel($receipt, auth()->user(), 'Hủy sau khi trả giữ chỗ');
        $this->assertStock(3, 0, 2);
    }

    public function test_reconciliation_reports_mismatches_without_rewriting_holds(): void
    {
        $order = $this->buy();
        $this->artisan('inventory:check')->expectsOutputToContain('0 bất thường')->assertSuccessful();
        ProductVariant::whereKey($this->variant->id)->update(['reserved_stock' => 1]);
        $this->warehouse->inventories()->update(['quantity' => 1]);
        $order->update(['status' => 'cancelled']);
        $this->artisan('inventory:check')->expectsOutputToContain('Lệch giữ hàng')
            ->expectsOutputToContain('Giữ vượt tồn kho')->expectsOutputToContain('vẫn giữ 2')->assertFailed();
        $this->assertSame(1, $this->variant->fresh()->reserved_stock);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'status' => 'held', 'quantity' => 2]);
    }

    public function test_storefront_and_admin_show_available_stock_and_prevent_overcommit(): void
    {
        $order = $this->buy();
        $this->get(route('products.show', 'phone'))->assertOk()
            ->assertViewHas('variantOptions', fn ($options) => $options->sole()['stock'] === 1);
        $item = app(CartService::class)->add($this->variant->product, $this->variant, 2);
        $this->get(route('cart.index'))->assertOk()->assertViewHas('hasInsufficientStock', true)->assertSee('Chỉ còn 1 sản phẩm');
        $this->patch(route('cart.update', $item), ['quantity' => 2])->assertSessionHasErrors('quantity');
        $this->post(route('checkout.buy-now'), [
            'product_id' => $this->variant->product_id, 'variant_id' => $this->variant->id, 'quantity' => 2,
        ])->assertSessionHasErrors('variant_id');
        $this->asAdmin();
        $this->get(route('admin.inventories.index'))->assertOk()->assertSee('Đang giữ 2')->assertSee('Khả dụng 1');
        $this->patch(route('admin.orders.updateStatus', $order), ['to_status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Đã giữ hàng');
    }

    public function test_cancelled_order_cannot_be_exported_by_a_stale_shipping_worker(): void
    {
        $order = $this->buy();
        $this->post(route('orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $order->fresh()->status);
        try {
            app(InventoryService::class)->deduct($order, $this->warehouse->id);
            $this->fail('Cancelled order was shipped');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('warehouse_id', $e->errors());
        }
        $this->assertStock(3, 0);
    }

    public function test_warehouse_with_holds_is_protected_even_if_inventory_has_drifted(): void
    {
        $this->buy();
        $this->warehouse->inventories()->update(['quantity' => 0]);
        $this->asAdmin();
        $this->put(route('admin.warehouses.update', $this->warehouse), [
            'name' => 'Kho A', 'code' => 'A', 'is_active' => 0,
        ])->assertSessionHasErrors('is_active');
        $this->assertTrue($this->warehouse->fresh()->is_active);
        $this->delete(route('admin.warehouses.destroy', $this->warehouse))->assertSessionHas('error');
        $this->assertDatabaseHas('warehouses', ['id' => $this->warehouse->id]);
    }

    public function test_warehouse_with_reservation_history_cannot_offer_an_invalid_delete(): void
    {
        $order = $this->buy();
        $this->post(route('orders.cancel', $order))->assertSessionHasNoErrors();
        $this->warehouse->inventories()->update(['quantity' => 0]);
        $this->variant->update(['stock' => 0]);
        $this->asAdmin();
        $url = route('admin.warehouses.destroy', $this->warehouse);
        $this->get(route('admin.warehouses.index'))->assertOk()->assertDontSee('action="'.$url.'"', false);
        $this->delete($url)->assertSessionHas('error');
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'status' => 'released']);
    }

    public function test_failed_outer_transaction_does_not_notify_or_forget_checkout(): void
    {
        $this->seed(RolePermissionSeeder::class);
        User::factory()->create()->assignRole('admin');
        app(CartService::class)->add($this->variant->product, $this->variant, 2);
        $quote = $this->get(route('checkout.index'))->assertOk()->viewData('quoteId');
        $this->withCookie(config('session.cookie'), session()->getId());
        $payload = ['quote_id' => $quote] + $this->data;
        DB::beginTransaction();
        try {
            $this->post(route('checkout.place'), $payload)->assertSessionHasNoErrors();
            $this->assertDatabaseCount('orders', 1);
            $this->assertStock(3, 2);
        } finally {
            DB::rollBack();
        }
        Notification::assertNothingSent();
        $this->assertStock(3, 0);
        foreach (['orders', 'order_items', 'checkout_submissions', 'stock_reservations'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->post(route('checkout.place'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 1);
        $this->assertStock(3, 2);
    }

    public function test_failed_outer_transaction_cannot_announce_shipping(): void
    {
        $order = $this->buy();
        $order->update(['status' => 'confirmed']);
        $this->asAdmin();
        User::factory()->create()->assignRole('admin');
        DB::beginTransaction();
        try {
            $this->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'shipping', 'warehouse_id' => $this->warehouse->id,
            ])->assertSessionHasNoErrors();
            $this->assertStock(1, 0, 1);
        } finally {
            DB::rollBack();
        }
        Notification::assertNothingSent();
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'status' => 'held']);
        $this->assertStock(3, 2);
    }

    public function test_releasing_an_inactive_variant_does_not_announce_it_for_sale(): void
    {
        Mail::fake();
        $order = $this->buy(3);
        $alert = StockAlert::create(['variant_id' => $this->variant->id, 'product_id' => $this->variant->product_id, 'email' => 'client@example.test']);
        $this->asAdmin();
        $this->put(route('admin.products.variants.update', [$this->variant->product, $this->variant]), [
            'name' => 'Blue', 'sku' => 'BLUE', 'price' => 100000, 'status' => 'inactive',
        ])->assertSessionHasNoErrors();
        $this->assertSame('inactive', $this->variant->fresh()->status);
        $this->assertStock(3, 3);
        $this->patch(route('admin.orders.updateStatus', $order), ['to_status' => 'cancelled', 'cancellation_reason' => 'Khách không nhận hàng'])->assertSessionHasNoErrors();
        $this->assertStock(3, 0);
        Mail::assertNothingOutgoing();
        $this->assertNull($alert->fresh()->notified_at);
    }

    public function test_legacy_orders_can_only_ship_free_units_and_never_release_other_holds(): void
    {
        $held = $this->buy();
        $legacy = $held->replicate();
        $legacy->order_number = 'ORD-LEGACY';
        $legacy->status = 'confirmed';
        $legacy->save();
        $legacy->items()->save($held->items()->sole()->replicate());
        $this->assertSame([], app(InventoryService::class)->availableShippingWarehouseIds($legacy, Warehouse::all()));
        $this->asAdmin();
        $ship = ['to_status' => 'shipping', 'warehouse_id' => $this->warehouse->id];
        $url = route('admin.orders.updateStatus', $legacy);
        $this->patch($url, $ship)->assertSessionHasErrors('warehouse_id');
        $this->assertSame('confirmed', $legacy->fresh()->status);
        $this->assertStock(3, 2);
        $this->patch($url, ['to_status' => 'cancelled', 'cancellation_reason' => 'Khách không nhận hàng'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $legacy->fresh()->status);
        $this->assertStock(3, 2);

        $another = $legacy->replicate();
        $another->order_number = 'ORD-LEGACY-2';
        $another->save();
        $line = $legacy->items()->sole()->replicate();
        $line->quantity = 1;
        $another->items()->save($line);
        $this->patch(route('admin.orders.updateStatus', $another), $ship)->assertSessionHasNoErrors();
        $this->assertSame('shipping', $another->fresh()->status);
        $this->assertStock(2, 2, 1);
        $this->assertDatabaseCount('stock_reservations', 1);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $held->id, 'status' => 'held', 'quantity' => 2]);
    }

    public function test_disabled_warehouses_do_not_enable_variant_only_checkout(): void
    {
        $this->warehouse->inventories()->delete();
        $this->warehouse->update(['is_active' => false]);
        try {
            $this->buy();
            $this->fail('Disabled warehouses bypassed');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Không có kho nào đủ hàng', $e->getMessage());
        }
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('stock_reservations', 0);
        $this->assertSame(0, $this->variant->fresh()->reserved_stock);
        $this->warehouse->delete();
        $order = $this->buy();
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $order->id, 'warehouse_id' => null, 'status' => 'held', 'quantity' => 2]);
        $this->assertSame(2, $this->variant->fresh()->reserved_stock);
    }

    public function test_retry_and_signed_return_keep_the_original_hold_and_deadline(): void
    {
        config(['vnpay.tmn_code' => 'TESTTMN', 'vnpay.hash_secret' => 'TESTSECRET', 'vnpay.return_url' => 'https://example.test/return']);
        $order = $this->buy(3, 'vnpay');
        $first = $order->payments()->sole();
        $payments = app(VNPayPayments::class);
        $payments->receive($order, ['vnp_TxnRef' => $first->reference, 'vnp_Amount' => (string) ($order->total * 100), 'vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02']);
        $this->travel(3)->minutes();
        $payments->retry($order, '127.0.0.1');
        $retry = $order->payments()->latest('id')->firstOrFail();
        $this->assertNotSame($first->reference, $retry->reference);
        $this->assertTrue($first->expires_at->equalTo($retry->expires_at));
        $params = ['vnp_TmnCode' => 'TESTTMN', 'vnp_TxnRef' => $retry->reference, 'vnp_Amount' => $retry->amount * 100, 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00'];
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params), 'TESTSECRET');
        $this->get(route('vnpay.return', $params))->assertOk()->assertSee('Đang chờ VNPay');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertSame('pending', $retry->fresh()->status);
        $this->assertDatabaseCount('stock_reservations', 1);
        $this->assertStock(3, 3);
        $this->travel(12)->minutes();
        $payments->expire($order->id);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertStock(3, 0);
    }

    public function test_repeated_release_and_shipment_do_not_touch_a_second_hold(): void
    {
        $first = $this->buy(1);
        $second = $this->buy(1);
        $third = $this->buy(1);
        $this->post(route('orders.cancel', $first))->assertSessionHasNoErrors();
        $service = app(InventoryService::class);
        DB::transaction(fn () => $service->releaseReservation(Order::lockForUpdate()->findOrFail($first->id)));
        $this->assertStock(3, 2);
        $second->update(['status' => 'confirmed']);
        $service->deduct($second, $this->warehouse->id);
        $second->update(['status' => 'shipping']);
        $service->deduct($second, $this->warehouse->id);
        $this->assertStock(2, 1, 1);
        $this->assertDatabaseHas('stock_reservations', ['order_id' => $third->id, 'status' => 'held']);
    }
}
