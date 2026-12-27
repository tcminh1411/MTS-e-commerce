<?php

namespace Tests\Feature\Admin;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\AdminActivityNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_shipping_selector_disables_warehouses_missing_any_required_quantity(): void
    {
        $order = $this->makeOrderWithItem('confirmed');
        $item = $order->items->first();
        $item->replicate()->save(); // Hai dòng cùng biến thể, mỗi dòng cần 2 sản phẩm.
        $other = $this->makeOrderWithItem()->items->first();
        $other->replicate()->fill(['order_id' => $order->id])->save();

        $enough = $this->makeWarehouse('WH-OK');
        $short = $this->makeWarehouse('WH-SHORT');
        $missing = $this->makeWarehouse('WH-MISSING');
        $off = $this->makeWarehouse('WH-OFF');
        $off->update(['is_active' => false]);
        $this->makeInventory($enough, $item->variant, 4);
        $this->makeInventory($enough, $other->variant, 2);
        $this->makeInventory($short, $item->variant, 3);
        $this->makeInventory($short, $other->variant, 2);
        $this->makeInventory($missing, $item->variant, 10);

        $response = $this->actingAs($this->admin())
            ->withSession(['_old_input' => ['warehouse_id' => $short->id]])
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertViewHas('availableWarehouseIds', [$enough->id])
            ->assertDontSee('WH-OFF')
            ->assertSee('Không đủ hàng');

        $dom = new \DOMDocument;
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new \DOMXPath($dom);
        foreach ([$enough, $short, $missing] as $warehouse) {
            $option = $xpath->query("//select[@id='warehouse-id']/option[@value='{$warehouse->id}']")->item(0);
            $this->assertNotNull($option);
            $this->assertSame($warehouse->id !== $enough->id, $option->hasAttribute('disabled'));
            $this->assertFalse($option->hasAttribute('selected'));
        }
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_shipping_selector_warns_when_no_warehouse_can_fulfil_the_order(): void
    {
        $order = $this->makeOrderWithItem('confirmed');
        $warehouse = $this->makeWarehouse('WH-EMPTY');
        $this->makeInventory($warehouse, $order->items->first()->variant, 0);
        $this->actingAs($this->admin())->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertViewHas('availableWarehouseIds', [])
            ->assertSee('Không có kho nào đủ hàng cho toàn bộ đơn này.');
    }

    public function test_shipping_selector_counts_only_this_orders_existing_reservation(): void
    {
        $order = $this->makeOrderWithItem('confirmed');
        $other = $this->makeOrderWithItem();
        $variant = $order->items->first()->variant;
        $reserved = $this->makeWarehouse('WH-RESERVED');
        $taken = $this->makeWarehouse('WH-TAKEN');
        foreach ([[$reserved, $order], [$taken, $other]] as [$warehouse, $owner]) {
            $this->makeInventory($warehouse, $variant, 0);
            StockMovement::create([
                'warehouse_id' => $warehouse->id, 'product_variant_id' => $variant->id,
                'type' => 'out', 'quantity' => -2, 'stock_before' => 2, 'stock_after' => 0,
                'reference_type' => 'order', 'reference_id' => $owner->id,
            ]);
        }
        $this->actingAs($this->admin())->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertViewHas('availableWarehouseIds', [$reserved->id])
            ->assertDontSee('Không có kho nào đủ hàng cho toàn bộ đơn này.');
    }

    public function test_admin_selects_warehouse_when_shipping_order_and_stock_is_deducted_there(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem();
        $firstWarehouse = $this->makeWarehouse('WH-1');
        $selectedWarehouse = $this->makeWarehouse('WH-2');
        $this->makeInventory($firstWarehouse, $order->items->first()->variant, 5);
        $this->makeInventory($selectedWarehouse, $order->items->first()->variant, 10);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Kho xuất hàng')
            ->assertSee('WH-2')
            ->assertSee('<option value="confirmed"', false)
            ->assertDontSee('<option value="shipping"', false)
            ->assertDontSee('<option value="completed"', false);

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'confirmed',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('confirmed', $order->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'shipping',
                'warehouse_id' => $selectedWarehouse->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('shipping', $order->fresh()->status);
        $this->assertSame(5, $firstWarehouse->inventories()->first()->quantity);
        $this->assertSame(8, $selectedWarehouse->inventories()->first()->quantity);
        $this->assertSame(13, $order->items->first()->variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $selectedWarehouse->id,
            'product_variant_id' => $order->items->first()->variant_id,
            'type' => 'out',
            'quantity' => -2,
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'completed',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(8, $selectedWarehouse->inventories()->first()->quantity);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'from_status' => 'pending',
            'to_status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'from_status' => 'confirmed',
            'to_status' => 'shipping',
        ]);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'from_status' => 'shipping',
            'to_status' => 'completed',
        ]);
    }

    public function test_admin_moves_existing_order_reservation_to_the_selected_shipping_warehouse(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem('confirmed');
        $reservedWarehouse = $this->makeWarehouse('WH-OLD');
        $selectedWarehouse = $this->makeWarehouse('WH-NEW');
        $variant = $order->items->first()->variant;
        $this->makeInventory($reservedWarehouse, $variant, 3);
        $this->makeInventory($selectedWarehouse, $variant, 10);
        StockMovement::create([
            'warehouse_id' => $reservedWarehouse->id,
            'product_variant_id' => $variant->id,
            'type' => 'out',
            'quantity' => -2,
            'stock_before' => 5,
            'stock_after' => 3,
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'shipping',
                'warehouse_id' => $selectedWarehouse->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(5, $reservedWarehouse->inventories()->first()->quantity);
        $this->assertSame(8, $selectedWarehouse->inventories()->first()->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $reservedWarehouse->id,
            'product_variant_id' => $variant->id,
            'type' => 'return',
            'quantity' => 2,
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $selectedWarehouse->id,
            'product_variant_id' => $variant->id,
            'type' => 'out',
            'quantity' => -2,
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
    }

    public function test_admin_cannot_ship_order_without_selecting_active_warehouse(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem('confirmed');

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'shipping',
            ])
            ->assertSessionHasErrors('warehouse_id');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'order',
            'reference_id' => $order->id,
            'type' => 'out',
        ]);
    }

    public function test_insufficient_stock_keeps_order_confirmed_and_does_not_create_movement(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem('confirmed');
        $warehouse = $this->makeWarehouse('WH-LOW');
        $this->makeInventory($warehouse, $order->items->first()->variant, 1);

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'shipping',
                'warehouse_id' => $warehouse->id,
            ])
            ->assertSessionHasErrors('warehouse_id');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(1, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
    }

    public function test_order_with_item_missing_variant_cannot_be_shipped(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem('confirmed');
        $warehouse = $this->makeWarehouse('WH-NO-VARIANT');
        $variantId = $order->items->first()->variant_id;
        $this->makeInventory($warehouse, $order->items->first()->variant, 5);
        $order->items->first()->update(['variant_id' => null]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Không thể giao đơn')
            ->assertSee('Đơn cần có biến thể hợp lệ')
            ->assertSee('Test product');

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'shipping',
                'warehouse_id' => $warehouse->id,
            ])
            ->assertSessionHasErrors('warehouse_id');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(5, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'product_variant_id' => $variantId,
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
    }

    public function test_order_with_soft_deleted_variant_shows_admin_warning_and_cannot_ship(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem('confirmed');
        $warehouse = $this->makeWarehouse('WH-DELETED-VARIANT');
        $variant = $order->items->first()->variant;
        $this->makeInventory($warehouse, $variant, 5);
        $variant->delete();

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Không thể giao đơn')
            ->assertSee('Test product');

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'shipping',
                'warehouse_id' => $warehouse->id,
            ])
            ->assertSessionHasErrors('warehouse_id');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(5, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
    }

    public function test_admin_cannot_skip_shipping_when_completing_order(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem('confirmed');
        $warehouse = $this->makeWarehouse('WH-NOT-SHIPPED');
        $this->makeInventory($warehouse, $order->items->first()->variant, 5);

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'completed',
            ])
            ->assertSessionHasErrors([
                'to_status' => 'Trạng thái đơn hàng phải được cập nhật theo thứ tự: Chờ xử lý → Đã xác nhận → Đang giao → Hoàn thành. Chỉ có thể hủy trước khi hoàn thành.',
            ]);

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(5, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
    }

    public function test_cancelling_shipped_order_restores_stock_to_the_selected_warehouse(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem('confirmed');
        $warehouse = $this->makeWarehouse('WH-SHIP');
        $otherWarehouse = $this->makeWarehouse('WH-OTHER');
        $this->makeInventory($warehouse, $order->items->first()->variant, 5);
        $this->makeInventory($otherWarehouse, $order->items->first()->variant, 7);

        $this->actingAs($admin)->patch(route('admin.orders.updateStatus', $order), [
            'to_status' => 'shipping',
            'warehouse_id' => $warehouse->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $url = route('admin.orders.updateStatus', $order);
        $this->patch($url, ['to_status' => 'cancelled'])->assertSessionHasErrors('cancellation_reason');
        $this->patch($url, ['to_status' => 'cancelled', 'cancellation_reason' => 'Thiếu hàng'])->assertSessionHasErrors('returned_to_stock');
        $this->assertSame('shipping', $order->fresh()->status);
        $this->assertDatabaseMissing('stock_movements', ['type' => 'return']);
        $this->actingAs($admin)->patch(route('admin.orders.updateStatus', $order), [
            'to_status' => 'cancelled',
            'returned_to_stock' => 1,
            'cancellation_reason' => 'Khách yêu cầu hủy',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->patch($url, ['to_status' => 'cancelled', 'cancellation_reason' => 'Lặp yêu cầu', 'returned_to_stock' => 1])->assertSessionHasErrors('to_status');
        $this->patch($url, ['to_status' => 'confirmed'])->assertSessionHasErrors('to_status');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('order_status_history', ['order_id' => $order->id, 'note' => 'Khách yêu cầu hủy', 'changed_by_admin_id' => $admin->id]);
        $this->assertSame(5, $warehouse->inventories()->first()->quantity);
        $this->assertSame(7, $otherWarehouse->inventories()->first()->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $order->items->first()->variant_id,
            'type' => 'return',
            'quantity' => 2,
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
    }

    public function test_cancelling_unshipped_order_does_not_increase_stock(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem();
        $warehouse = $this->makeWarehouse('WH-PENDING');
        $this->makeInventory($warehouse, $order->items->first()->variant, 5);

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'cancelled',
                'cancellation_reason' => 'Khách yêu cầu hủy',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(5, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'warehouse_id' => $warehouse->id,
            'reference_type' => 'order',
            'reference_id' => $order->id,
            'type' => 'return',
        ]);
    }

    public function test_admin_cannot_skip_confirmation_when_shipping_order(): void
    {
        $admin = $this->admin();
        $order = $this->makeOrderWithItem();
        $warehouse = $this->makeWarehouse('WH-SKIP-CONFIRMATION');
        $this->makeInventory($warehouse, $order->items->first()->variant, 5);

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'shipping',
                'warehouse_id' => $warehouse->id,
            ])
            ->assertSessionHasErrors([
                'to_status' => 'Trạng thái đơn hàng phải được cập nhật theo thứ tự: Chờ xử lý → Đã xác nhận → Đang giao → Hoàn thành. Chỉ có thể hủy trước khi hoàn thành.',
            ]);

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(5, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'reference_type' => 'order',
            'reference_id' => $order->id,
        ]);
        $this->assertDatabaseCount('order_status_history', 0);
    }

    public function test_changing_order_status_notifies_other_admins(): void
    {
        $admin = $this->admin();
        $notificationRecipient = $this->admin();
        $order = $this->makeOrderWithItem();
        Notification::fake();

        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order), [
                'to_status' => 'cancelled',
                'cancellation_reason' => 'Khách yêu cầu hủy',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $order->fresh()->status);
        Notification::assertSentTo(
            $notificationRecipient,
            AdminActivityNotification::class,
            fn (AdminActivityNotification $notification): bool => $notification->title === 'Cập nhật trạng thái đơn hàng'
                && $notification->message === 'Đơn #'.$order->id.' chuyển sang trạng thái: Đã hủy'
                && $notification->url === route('admin.orders.show', $order),
        );
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_cannot_cancel_an_inconsistent_order_or_a_completed_order(): void
    {
        $this->actingAs($this->admin());
        $warehouse = $this->makeWarehouse('WH-ERR');
        foreach (['pending', 'confirmed', 'shipping', 'completed'] as $status) {
            $order = $this->makeOrderWithItem($status);
            $variant = $order->items->first()->variant;
            $this->makeInventory($warehouse, $variant, 5);
            StockMovement::create(['warehouse_id' => $warehouse->id, 'product_variant_id' => $variant->id, 'type' => 'out', 'quantity' => -1, 'stock_before' => 6, 'stock_after' => 5, 'reference_type' => 'order', 'reference_id' => $order->id]);
            $url = route('admin.orders.updateStatus', $order);
            $this->patch($url, ['to_status' => 'cancelled', 'returned_to_stock' => 1, 'cancellation_reason' => 'Khách đổi ý'])
                ->assertSessionHasErrors($status === 'shipping' ? 'returned_to_stock' : 'to_status');
            $this->assertSame($status, $order->fresh()->status);
            $this->assertSame(5, $variant->fresh()->stock);
        }
        $this->assertDatabaseMissing('stock_movements', ['type' => 'return']);
        $this->assertDatabaseCount('order_status_history', 0);
    }

    public function test_unpaid_vnpay_cannot_ship_and_paid_cancellation_does_not_refund(): void
    {
        $order = $this->makeOrderWithItem('confirmed');
        $order->update(['payment_method' => 'vnpay']);
        $warehouse = $this->makeWarehouse('WH-VNP');
        $this->makeInventory($warehouse, $order->items->first()->variant, 5);
        $url = route('admin.orders.updateStatus', $order);
        $this->actingAs($this->admin())->patch($url, ['to_status' => 'shipping', 'warehouse_id' => $warehouse->id])->assertSessionHasErrors('to_status');
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->patch(route('admin.orders.updatePaymentStatus', $order), ['payment_status' => 'paid'])->assertSessionHas('error');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $order->update(['payment_status' => 'paid']);
        $this->patch($url, ['to_status' => 'cancelled', 'cancellation_reason' => 'Khách đổi ý'])->assertSessionHas('success');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseCount('order_refunds', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function makeOrderWithItem(string $status = 'pending'): Order
    {
        $product = Product::create([
            'name' => 'Test product',
            'slug' => 'test-product-'.Str::lower(Str::random(8)),
            'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-'.Str::upper(Str::random(8)),
            'name' => 'Default',
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);
        $order = Order::create([
            'order_number' => 'ORD-'.Str::upper(Str::random(12)),
            'status' => $status,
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
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'quantity' => 2,
            'unit_price' => 1000,
            'line_total' => 2000,
        ]);

        return $order->load('items.variant');
    }

    private function makeWarehouse(string $code): Warehouse
    {
        return Warehouse::create([
            'name' => $code,
            'code' => $code,
            'is_active' => true,
        ]);
    }

    private function makeInventory(Warehouse $warehouse, ProductVariant $variant, int $quantity): Inventory
    {
        $inventory = Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);
        $variant->update(['stock' => $variant->fresh()->stock + $quantity]);

        return $inventory;
    }
}
