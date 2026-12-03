<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_switch_between_managed_accounts_and_customer_accounts(): void
    {
        $admin = $this->userWithRole('admin', 'Main administrator');
        $staff = $this->userWithRole('staff', 'Staff account');
        $customer = User::factory()->create(['full_name' => 'Customer account']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['type' => 'admin']))
            ->assertOk()
            ->assertSee('Staff account')
            ->assertDontSee('Customer account');

        $this->get(route('admin.users.index', ['type' => 'user']))
            ->assertOk()
            ->assertSee('Customer account')
            ->assertDontSee('Staff account');

        $this->get(route('admin.users.edit', ['user' => $staff, 'type' => 'admin']))
            ->assertOk()
            ->assertSee('Dùng bộ quyền mặc định của vai trò')
            ->assertSee('Vai trò được gán: staff')
            ->assertSee('Vai trò và quyền mặc định đang áp dụng')
            ->assertSee('product.view')
            ->assertSee('warehouse.manage');

        $this->get(route('admin.users.edit', ['user' => $customer, 'type' => 'user']))
            ->assertOk()
            ->assertDontSee('Quyền quản trị');
    }

    public function test_admin_can_create_account_with_an_existing_role(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('staff - quyền nhân viên')
            ->assertSee('warehouse - quyền kho')
            ->assertSee('admin - toàn quyền');

        $response = $this->post(route('admin.users.store'), [
            'full_name' => 'New warehouse account',
            'email' => 'new-warehouse@example.test',
            'phone' => '0907654321',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'role' => 'warehouse',
        ]);

        $account = User::where('email', 'new-warehouse@example.test')->firstOrFail();

        $response->assertRedirect(route('admin.users.edit', ['user' => $account, 'type' => 'admin']))
            ->assertSessionHasNoErrors();

        $this->assertSame('active', $account->status);
        $this->assertTrue(Hash::check('SecurePassword123!', $account->password));
        $this->assertTrue($account->hasRole('warehouse'));
        $this->assertTrue($account->hasPermissionTo('inventory.view'));
    }

    public function test_admin_can_create_a_full_admin_account_when_selected(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'full_name' => 'Additional admin',
                'email' => 'additional-admin@example.test',
                'password' => 'SecurePassword123!',
                'password_confirmation' => 'SecurePassword123!',
                'role' => 'admin',
            ])
            ->assertSessionHasNoErrors();

        $account = User::where('email', 'additional-admin@example.test')->firstOrFail();
        $this->assertTrue($account->hasRole('admin'));
        $this->assertTrue($account->hasPermissionTo('user.update'));
    }

    public function test_assigning_a_role_replaces_existing_roles_and_custom_permissions(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $customPermission = Permission::findByName('warehouse.manage', 'web');
        $staff->givePermissionTo($customPermission);
        $staff->permissions_override = true;
        $staff->save();

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $staff), ['role' => 'warehouse'])
            ->assertRedirect(route('admin.users.edit', ['user' => $staff, 'type' => 'admin']))
            ->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertFalse($staff->permissions_override);
        $this->assertTrue($staff->hasRole('warehouse'));
        $this->assertFalse($staff->hasRole('staff'));
        $this->assertTrue($staff->getDirectPermissions()->isEmpty());
        $this->assertTrue($staff->hasPermissionTo('inventory.view'));
        $this->assertFalse($staff->hasPermissionTo('product.view'));
    }

    public function test_non_admin_with_role_management_permission_cannot_assign_admin_role(): void
    {
        $staff = $this->userWithRole('staff');
        $staff->givePermissionTo(['user.update', 'role.update']);
        $target = $this->userWithRole('warehouse');

        $this->actingAs($staff)
            ->post(route('admin.users.store'), [
                'full_name' => 'Blocked admin',
                'email' => 'blocked-admin@example.test',
                'password' => 'SecurePassword123!',
                'password_confirmation' => 'SecurePassword123!',
                'role' => 'admin',
            ])
            ->assertSessionHasErrors('role');

        $this->patch(route('admin.users.role', $target), ['role' => 'admin'])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'blocked-admin@example.test']);
        $this->assertTrue($target->fresh()->hasRole('warehouse'));
    }

    public function test_staff_without_account_permissions_cannot_open_account_management(): void
    {
        $staff = $this->userWithRole('staff');

        $this->actingAs($staff)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_update_and_lock_a_customer_account(): void
    {
        $admin = $this->userWithRole('admin');
        $customer = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $customer), [
                'full_name' => 'Updated customer',
                'email' => 'updated-customer@example.test',
                'phone' => '0901234567',
                'status' => 'inactive',
            ])
            ->assertRedirect(route('admin.users.index', ['type' => 'user']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'full_name' => 'Updated customer',
            'email' => 'updated-customer@example.test',
            'phone' => '0901234567',
            'status' => 'inactive',
        ]);

        $this->actingAs($customer->fresh())
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_lock_the_primary_admin_or_the_current_account(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), [
                'full_name' => $admin->full_name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'status' => 'inactive',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_custom_permissions_replace_role_permissions_and_can_be_restored(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $customPermission = Permission::findByName('warehouse.manage', 'web');

        $this->actingAs($admin)
            ->patch(route('admin.users.permissions', $staff), [
                'mode' => 'custom',
                'permissions' => [$customPermission->id],
            ])
            ->assertRedirect(route('admin.users.edit', ['user' => $staff, 'type' => 'admin']))
            ->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertTrue($staff->permissions_override);
        $this->assertTrue($staff->hasPermissionTo('warehouse.manage'));
        $this->assertFalse($staff->hasPermissionTo('product.view'));

        $this->patch(route('admin.users.permissions', $staff), ['mode' => 'role'])
            ->assertRedirect(route('admin.users.edit', ['user' => $staff, 'type' => 'admin']))
            ->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertFalse($staff->permissions_override);
        $this->assertTrue($staff->hasPermissionTo('product.view'));
        $this->assertFalse($staff->hasPermissionTo('warehouse.manage'));
    }

    public function test_custom_permissions_are_used_when_redirecting_to_dashboard(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $orderPermission = Permission::findByName('order.view', 'web');

        $this->actingAs($admin)
            ->patch(route('admin.users.permissions', $staff), [
                'mode' => 'custom',
                'permissions' => [$orderPermission->id],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($staff->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.orders.index'));
    }

    public function test_cannot_assign_admin_permissions_to_a_customer_or_primary_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $customer = User::factory()->create();
        $primaryAdmin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->patch(route('admin.users.permissions', $customer), ['mode' => 'custom'])
            ->assertForbidden();

        $this->patch(route('admin.users.permissions', $primaryAdmin), ['mode' => 'custom'])
            ->assertForbidden();
    }

    public function test_custom_permission_ids_must_exist(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');

        $this->actingAs($admin)
            ->patch(route('admin.users.permissions', $staff), [
                'mode' => 'custom',
                'permissions' => [PHP_INT_MAX],
            ])
            ->assertSessionHasErrors('permissions.0');

        $this->assertFalse($staff->fresh()->permissions_override);
    }

    private function userWithRole(string $role, string $name = 'Test account'): User
    {
        $user = User::factory()->create(['full_name' => $name]);
        $user->assignRole($role);

        return $user;
    }
}
