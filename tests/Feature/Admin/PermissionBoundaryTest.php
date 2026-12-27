<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PermissionBoundaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Notification::fake();
        $this->seed(RolePermissionSeeder::class);
    }

    private function account(string $role, ?array $custom = null): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);
        if ($custom !== null) {
            $user->syncPermissions($custom);
            $user->permissions_override = true;
            $user->save();
        }

        return $user->fresh();
    }

    private function pendingOrder(): Order
    {
        return Order::create([
            'order_number' => 'ORD-TST-'.uniqid(), 'status' => 'pending',
            'payment_status' => 'unpaid', 'payment_method' => 'cod',
            'subtotal' => 100000, 'discount_amount' => 0, 'shipping_fee' => 0,
            'total' => 100000, 'shipping_rate_name' => 'Standard',
            'recipient_name' => 'Test', 'recipient_phone' => '0900000000',
            'shipping_address' => 'Test addr', 'placed_at' => now(),
        ]);
    }

    public function test_update_and_cancel_are_independent(): void
    {
        $order = $this->pendingOrder();
        $url = route('admin.orders.updateStatus', $order);
        $staff = $this->account('staff');
        $cancelOnly = $this->account('sales', ['order.cancel']);
        $this->actingAs($staff)->patch($url, ['to_status' => 'cancelled', 'cancellation_reason' => 'Khách yêu cầu hủy'])->assertForbidden();
        $this->actingAs($cancelOnly)->patch($url, ['to_status' => 'confirmed'])->assertForbidden();
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, $order->statusHistory()->count());
        $this->actingAs($staff)->patch($url, ['to_status' => 'confirmed'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->actingAs($cancelOnly)->patch($url, ['to_status' => 'cancelled', 'cancellation_reason' => 'Khách yêu cầu hủy'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_revoked_order_view_applies_to_both_invoice_routes(): void
    {
        Pdf::shouldReceive('loadView')->never();
        $order = $this->pendingOrder();
        foreach (['staff', 'sales'] as $role) {
            $this->actingAs($this->account($role, []));
            $this->get(route('orders.invoice', $order))->assertForbidden();
            $this->get(route('admin.orders.invoice', $order))->assertForbidden();
        }
    }

    public function test_explicit_order_view_grants_invoice_access_independent_of_role(): void
    {
        $order = $this->pendingOrder();
        Pdf::shouldReceive('loadView')->twice()->andReturnSelf();
        Pdf::shouldReceive('setPaper')->twice()->with('a4', 'portrait')->andReturnSelf();
        Pdf::shouldReceive('stream')->twice()->andReturn(response('pdf'));
        $this->actingAs($this->account('warehouse', ['order.view']));
        $this->get(route('orders.invoice', $order))->assertOk();
        $this->get(route('admin.orders.invoice', $order))->assertOk();
    }

    public function test_delegates_cannot_edit_admin_or_grant_unheld_permissions(): void
    {
        $manager = $this->account('staff', ['user.update', 'role.update']);
        $target = $this->account('warehouse', []);
        $admin = $this->account('admin');
        $this->actingAs($manager);
        $this->get(route('admin.users.edit', $admin))->assertForbidden();
        $this->patch(route('admin.users.update', $admin), [
            'full_name' => 'Changed', 'email' => 'change@example.test', 'status' => 'active',
        ])->assertForbidden();
        $payload = ['mode' => 'custom', 'permissions' => [Permission::findByName('order.refund', 'web')->id]];
        $this->patch(route('admin.users.permissions', $manager), $payload)->assertForbidden();
        $this->patch(route('admin.users.permissions', $target), $payload)->assertForbidden();
        $this->patch(route('admin.users.permissions', $target), ['mode' => 'role'])->assertForbidden();
        $this->patch(route('admin.users.role', $target), ['role' => 'sales'])->assertSessionHasErrors('role');
        $this->assertTrue($target->fresh()->getAllPermissions()->isEmpty());
        $this->assertSame($admin->email, $admin->fresh()->email);
    }

    public function test_both_management_permissions_are_required(): void
    {
        $target = $this->account('staff');
        foreach ([[], ['user.update'], ['role.update']] as $permissions) {
            $this->actingAs($this->account('staff', $permissions));
            $this->patch(route('admin.users.permissions', $target), ['mode' => 'custom'])->assertForbidden();
            $this->patch(route('admin.users.role', $target), ['role' => 'warehouse'])->assertForbidden();
        }
        $this->assertTrue($target->fresh()->hasRole('staff'));
        $this->assertFalse($target->fresh()->permissions_override);
    }
}
