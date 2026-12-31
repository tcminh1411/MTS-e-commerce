<?php

namespace Tests\Feature\Shop;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_cancel_with_unreturned_export(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);
        $warehouse = Warehouse::create([
            'name' => 'Main warehouse',
            'code' => 'MAIN',
            'is_active' => true,
        ]);
        $product = Product::create([
            'name' => 'Test product',
            'slug' => 'test-product',
            'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TEST-SKU',
            'name' => 'Default',
            'is_default' => true,
            'stock' => 8,
            'status' => 'active',
        ]);
        Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 8,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'product_name' => 'Test product',
            'variant_name' => 'Default',
            'quantity' => 2,
            'unit_price' => 1000,
            'line_total' => 2000,
        ]);
        StockMovement::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'type' => 'out',
            'quantity' => -2,
            'stock_before' => 10,
            'stock_after' => 8,
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);

        $this->actingAs($user)->get(route('orders.show', $order))->assertOk()->assertDontSee(route('orders.cancel', $order));
        $this->post(route('orders.cancel', $order))->assertSessionHasErrors('order');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(8, $variant->fresh()->stock);
        $this->assertSame(8, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', ['type' => 'return', 'reference_id' => $order->id]);
        $this->assertDatabaseCount('order_status_history', 0);
    }

    public function test_customer_can_cancel_pending_unpaid_cod_without_stock_change(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);
        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Hủy đơn hàng')
            ->assertSee(route('orders.cancel', $order));

        $this->actingAs($user)
            ->post(route('orders.cancel', $order))
            ->assertRedirect()
            ->assertSessionHas('success', 'Đã hủy đơn hàng '.$order->order_number.'.');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'from_status' => 'pending',
            'to_status' => 'cancelled',
            'changed_by_user_id' => $user->id,
        ]);
    }

    #[DataProvider('ineligibleOrders')]
    public function test_customer_cannot_cancel_order_outside_cancellable_state(array $overrides): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, $overrides);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Hủy đơn hàng');

        $this->actingAs($user)
            ->post(route('orders.cancel', $order))
            ->assertRedirect()
            ->assertSessionHas('error', 'Chỉ có thể hủy đơn COD đang chờ xử lý và chưa thanh toán.');

        $this->assertSame($overrides['status'] ?? 'pending', $order->fresh()->status);
        $this->assertDatabaseMissing('order_status_history', [
            'order_id' => $order->id,
            'to_status' => 'cancelled',
        ]);
    }

    public static function ineligibleOrders(): array
    {
        return [
            'confirmed order' => [['status' => 'confirmed']],
            'paid order' => [['payment_status' => 'paid']],
            'online payment order' => [['payment_method' => 'vnpay']],
        ];
    }

    public function test_customer_cannot_cancel_another_users_order(): void
    {
        $order = $this->makeOrder(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('orders.cancel', $order))
            ->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_customer_can_confirm_receipt_of_a_shipping_order_and_records_actor(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, ['status' => 'shipping']);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Xác nhận đã nhận hàng')
            ->assertSee(route('orders.confirm-received', $order));

        $this->actingAs($user)
            ->patch(route('orders.confirm-received', $order))
            ->assertRedirect()
            ->assertSessionHas('success', 'Cảm ơn bạn đã xác nhận đã nhận hàng.');

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'from_status' => 'shipping',
            'to_status' => 'completed',
            'note' => 'Khách hàng đã xác nhận đã nhận hàng.',
            'changed_by_user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->patch(route('orders.confirm-received', $order))
            ->assertRedirect()
            ->assertSessionHas('error', 'Chỉ có thể xác nhận đã nhận hàng khi đơn đang giao.');

        $this->assertDatabaseCount('order_status_history', 1);
    }

    public function test_guest_can_confirm_receipt_for_an_order_in_their_session(): void
    {
        $order = $this->makeOrder(null, ['status' => 'shipping']);

        $this->withSession(['guest_order_ids' => [$order->id]])
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Xác nhận đã nhận hàng');

        $this->withSession(['guest_order_ids' => [$order->id]])
            ->patch(route('orders.confirm-received', $order))
            ->assertRedirect()
            ->assertSessionHas('success', 'Cảm ơn bạn đã xác nhận đã nhận hàng.');

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'from_status' => 'shipping',
            'to_status' => 'completed',
            'note' => 'Khách hàng đã xác nhận đã nhận hàng.',
            'changed_by_user_id' => null,
        ]);
    }

    #[DataProvider('ordersNotShipping')]
    public function test_customer_cannot_confirm_receipt_unless_order_is_shipping(array $overrides): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, $overrides);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Xác nhận đã nhận hàng');

        $this->actingAs($user)
            ->patch(route('orders.confirm-received', $order))
            ->assertRedirect()
            ->assertSessionHas('error', 'Chỉ có thể xác nhận đã nhận hàng khi đơn đang giao.');

        $this->assertSame($overrides['status'], $order->fresh()->status);
        $this->assertDatabaseMissing('order_status_history', [
            'order_id' => $order->id,
            'to_status' => 'completed',
        ]);
    }

    public static function ordersNotShipping(): array
    {
        return [
            'pending order' => [['status' => 'pending']],
            'confirmed order' => [['status' => 'confirmed']],
            'completed order' => [['status' => 'completed']],
            'cancelled order' => [['status' => 'cancelled']],
        ];
    }

    public function test_customer_cannot_confirm_receipt_for_another_users_order(): void
    {
        $order = $this->makeOrder(User::factory()->create(), ['status' => 'shipping']);

        $this->actingAs(User::factory()->create())
            ->patch(route('orders.confirm-received', $order))
            ->assertForbidden();

        $this->assertSame('shipping', $order->fresh()->status);
        $this->assertDatabaseMissing('order_status_history', [
            'order_id' => $order->id,
            'to_status' => 'completed',
        ]);
    }

    public function test_guest_can_cancel_order_saved_in_guest_order_session(): void
    {
        $order = $this->makeOrder();
        Warehouse::create([
            'name' => 'Main warehouse',
            'code' => 'MAIN',
            'is_active' => true,
        ]);

        $this->withSession(['guest_order_ids' => [$order->id]])
            ->post(route('orders.cancel', $order))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'from_status' => 'pending',
            'to_status' => 'cancelled',
            'changed_by_user_id' => null,
        ]);
    }

    public function test_json_receipt_confirmation_refreshes_content_and_rejects_repetition(): void
    {
        $owner = User::factory()->create();
        $order = $this->makeOrder($owner, ['status' => 'shipping']);
        $url = route('orders.confirm-received', $order);
        $this->actingAs(User::factory()->create())->patchJson($url)->assertForbidden();
        $response = $this->actingAs($owner)->patchJson($url)->assertOk()->assertJsonPath('ok', true);
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertStringNotContainsString($url, $response->json('html'));
        $this->patchJson($url)->assertStatus(409)->assertJsonPath('ok', false);
        $this->assertSame(1, $order->statusHistory()->where('to_status', 'completed')->count());
    }

    public function test_json_guest_cancellation_respects_the_guest_session(): void
    {
        $order = $this->makeOrder();
        $url = route('orders.cancel', $order);
        $this->postJson($url)->assertForbidden();
        $this->withSession(['guest_order_ids' => [$order->id]])->postJson($url)
            ->assertOk()->assertJsonStructure(['ok', 'html', 'message']);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    #[DataProvider('uncompletedOrderStates')]
    public function test_cancellation_before_completion_preserves_sales(string $status): void
    {
        $order = $this->makeOrder(null, ['status' => $status]);
        $product = $this->addOrderLineWithPreviousSales($order);

        $order->update(['status' => 'cancelled']);

        $this->assertSame(10, $product->fresh()->sold_count);
    }

    public static function uncompletedOrderStates(): array
    {
        return [
            'pending' => ['pending'],
            'confirmed' => ['confirmed'],
            'shipping' => ['shipping'],
        ];
    }

    public function test_cancellation_reverses_only_sales_from_this_completed_order(): void
    {
        $order = $this->makeOrder(null, ['status' => 'shipping']);
        $product = $this->addOrderLineWithPreviousSales($order);

        $order->update(['status' => 'completed']);
        $this->assertSame(12, $product->fresh()->sold_count);

        $order->update(['status' => 'cancelled']);
        $this->assertSame(10, $product->fresh()->sold_count);

        $order->update(['note' => 'Đã kiểm tra']);
        $this->assertSame(10, $product->fresh()->sold_count);
    }

    public function test_return_at_exact_seven_day_deadline_is_accepted_once(): void
    {
        $order = $this->completeOrderForReturn();
        $this->travel(7)->days();
        $url = route('orders.return.store', $order);
        $data = ['reason' => 'Sản phẩm không lên nguồn'];

        $this->post($url, $data)->assertRedirect(route('orders.show', $order))->assertSessionHas('success');
        $this->assertDatabaseHas('return_requests', [
            'order_id' => $order->id, 'user_id' => $order->user_id, 'status' => 'pending',
        ]);
        $this->post($url, $data)->assertSessionHas('error');
        $this->assertSame(1, $order->returnRequest()->count());
    }

    public function test_open_return_form_expires_before_submission(): void
    {
        $order = $this->completeOrderForReturn();
        $this->travel(6)->days();
        $this->get(route('orders.return.create', $order))->assertOk();
        $this->travel(1)->days();
        $this->travel(1)->seconds();

        $this->post(route('orders.return.store', $order), ['reason' => 'Màn hình bị lỗi hiển thị'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error', 'Đã quá thời hạn 7 ngày đổi trả cho đơn hàng này.');
        $this->assertDatabaseMissing('return_requests', ['order_id' => $order->id]);
    }

    public function test_payment_update_does_not_extend_return_deadline(): void
    {
        $order = $this->completeOrderForReturn();
        $this->travel(8)->days();
        $order->update(['payment_status' => 'paid']);
        $order->statusHistory()->create([
            'from_status' => 'completed', 'to_status' => 'completed', 'note' => '[Payment] unpaid → paid',
        ]);

        $error = 'Đã quá thời hạn 7 ngày đổi trả cho đơn hàng này.';
        $this->get(route('orders.return.create', $order))->assertSessionHas('error', $error);
        $this->post(route('orders.return.store', $order), ['reason' => 'Sản phẩm bị lỗi màn hình'])
            ->assertSessionHas('error', $error);
        $this->assertDatabaseMissing('return_requests', ['order_id' => $order->id]);
    }

    public function test_missing_completion_history_requires_manual_support(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, ['status' => 'completed']);
        $error = 'Chưa xác định được ngày hoàn thành. Vui lòng liên hệ cửa hàng để được hỗ trợ đổi trả.';

        $this->actingAs($user)->get(route('orders.return.create', $order))->assertSessionHas('error', $error);
        $this->post(route('orders.return.store', $order), ['reason' => 'Sản phẩm bị lỗi màn hình'])
            ->assertSessionHas('error', $error);
        $this->assertDatabaseMissing('return_requests', ['order_id' => $order->id]);
    }

    public function test_another_customer_cannot_request_a_return(): void
    {
        $order = $this->completeOrderForReturn();
        $this->actingAs(User::factory()->create());
        $this->get(route('orders.return.create', $order))->assertForbidden();
        $this->post(route('orders.return.store', $order), ['reason' => 'Sản phẩm bị lỗi màn hình'])
            ->assertForbidden();
        $this->assertDatabaseMissing('return_requests', ['order_id' => $order->id]);
    }

    private function completeOrderForReturn(): Order
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $order = $this->makeOrder($user, ['status' => 'shipping']);
        $this->actingAs($user)->patch(route('orders.confirm-received', $order))->assertSessionHas('success');

        return $order->refresh();
    }

    private function addOrderLineWithPreviousSales(Order $order): Product
    {
        $product = Product::create([
            'name' => 'Test product', 'slug' => 'test-'.Str::random(12), 'status' => 'active',
        ]);
        $product->forceFill(['sold_count' => 10])->save();
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name,
            'unit_price' => 1000, 'quantity' => 2, 'line_total' => 2000,
        ]);

        return $product;
    }

    private function makeOrder(?User $user = null, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'ORD-TEST-'.Str::upper(Str::random(10)),
            'user_id' => $user?->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'subtotal' => 2000,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total' => 2000,
            'shipping_rate_name' => 'Standard',
            'recipient_name' => 'Test customer',
            'recipient_phone' => '0900000000',
            'shipping_address' => 'Test address',
            'placed_at' => now(),
        ], $overrides));
    }

    public function test_stale_guest_session_cannot_access_an_account_order(): void
    {
        $order = $this->makeOrder(User::factory()->create());
        $this->withSession(['guest_order_ids' => [$order->id]]);
        $this->get(route('orders.index'))->assertOk()->assertDontSee($order->order_number);
        foreach (['orders.show', 'orders.invoice', 'orders.return.create', 'checkout.success'] as $route) {
            $this->get(route($route, $order))->assertForbidden();
        }
        $this->post(route('orders.cancel', $order))->assertForbidden();
        $this->post(route('orders.return.store', $order))->assertForbidden();
        $this->assertSame('pending', $order->fresh()->status);
    }
}
