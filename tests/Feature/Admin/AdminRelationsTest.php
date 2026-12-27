<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminRelationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_physical_foreign_keys_point_to_the_right_accounts(): void
    {
        foreach ([
            ['admins', 'user_id', 'users'],
            ['orders', 'user_id', 'users'],
            ['orders', 'processed_by_admin_id', 'admins'],
            ['return_requests', 'user_id', 'users'],
            ['return_requests', 'processed_by_admin_id', 'admins'],
            ['products', 'created_by', 'admins'],
            ['import_receipts', 'created_by', 'admins'],
            ['import_receipts', 'confirmed_by', 'admins'],
            ['reviews', 'moderated_by_admin_id', 'admins'],
            ['stock_movements', 'created_by_admin_id', 'admins'],
            ['order_status_history', 'changed_by_admin_id', 'admins'],
        ] as [$table, $column, $target]) {
            $fk = collect(Schema::getForeignKeys($table))->first(fn ($fk) => $fk['columns'] === [$column]);
            $this->assertSame($target, $fk['foreign_table'] ?? null, "$table.$column");
            $this->assertSame([$target === 'users' ? 'id' : 'user_id'], $fk['foreign_columns']);
        }
    }

    public function test_profile_is_unique_and_does_not_grant_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');
        $this->assertNull($user->adminProfile);
        $user->syncRoles('warehouse');
        $this->assertTrue($user->fresh()->adminProfile->user->is($user));
        $user->syncRoles('admin');
        $this->assertSame(1, Admin::whereKey($user->id)->count());
        $user->syncRoles('customer');
        $this->assertFalse($user->fresh()->can('order.update'));
        $this->assertDatabaseHas('admins', ['user_id' => $user->id]);
    }

    public function test_order_keeps_buyer_and_first_handler_and_logs_each_actor(): void
    {
        $buyer = User::factory()->create();
        $buyer->assignRole('customer');
        $first = User::factory()->create();
        $second = User::factory()->create();
        $first->assignRole('admin');
        $second->assignRole('admin');
        $order = Order::create([
            'order_number' => 'MTS-REL-01', 'user_id' => $buyer->id,
            'shipping_rate_name' => 'Giao hàng tiêu chuẩn',
            'payment_method' => 'cod', 'subtotal' => 2000, 'total' => 2000,
            'recipient_name' => 'Test', 'recipient_phone' => '0900000000',
            'shipping_address' => 'Test', 'status' => 'pending',
        ]);
        $url = route('admin.orders.updateStatus', $order);
        $this->actingAs($buyer)->patch($url, ['to_status' => 'confirmed'])->assertForbidden();
        $this->assertNull($order->fresh()->processed_by_admin_id);
        $this->actingAs($first)->patch($url, ['to_status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->actingAs($second)->patch($url, ['to_status' => 'cancelled', 'cancellation_reason' => 'Khách yêu cầu hủy'])->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertTrue($order->user->is($buyer));
        $this->assertSame($first->id, $order->processor->user_id);
        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id, 'to_status' => 'confirmed',
            'changed_by_admin_id' => $first->id, 'changed_by_user_id' => null,
        ]);
        $last = $order->statusHistory()->where('to_status', 'cancelled')->with('changedBy:id,full_name')->firstOrFail();
        $this->assertTrue($last->changedBy->is($second));
        $this->assertSame($second->id, $last->changedByAdmin->user_id);
    }

    public function test_history_cannot_identify_two_actors_on_the_same_row(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Mỗi dòng chỉ có một người thực hiện.');
        OrderStatusHistory::create(['changed_by_admin_id' => 1, 'changed_by_user_id' => 2]);
    }
}
