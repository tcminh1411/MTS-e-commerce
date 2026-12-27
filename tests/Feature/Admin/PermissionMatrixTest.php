<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    // Independent expectations. Do not derive these lists from the seeder being tested.
    private const MATRIX = [
        'admin' => [
            'dashboard.view',
            'product.view', 'product.create', 'product.update', 'product.delete',
            'category.view', 'category.create', 'category.update', 'category.delete',
            'brand.view', 'brand.create', 'brand.update', 'brand.delete',
            'attribute.view', 'attribute.create', 'attribute.update', 'attribute.delete',
            'order.view', 'order.update', 'order.cancel', 'order.refund',
            'import-receipt.view', 'import-receipt.create', 'import-receipt.update',
            'import-receipt.approve', 'import-receipt.cancel', 'import-receipt.delete',
            'inventory.view', 'inventory.adjust', 'inventory.bulk',
            'coupon.view', 'coupon.create', 'coupon.update', 'coupon.delete',
            'content.manage', 'review.manage', 'supplier.manage', 'warehouse.manage',
            'shipping.view', 'shipping.update', 'user.view', 'user.update', 'user.delete',
            'role.view', 'role.update',
        ],
        'staff' => [
            'dashboard.view', 'product.view', 'product.create', 'product.update',
            'category.view', 'category.create', 'category.update',
            'brand.view', 'brand.create', 'brand.update', 'attribute.view',
            'order.view', 'order.update', 'import-receipt.view', 'import-receipt.create',
            'import-receipt.update', 'inventory.view', 'inventory.adjust',
            'coupon.view', 'coupon.create', 'coupon.update',
        ],
        'sales' => [
            'order.view', 'order.update', 'order.cancel', 'order.refund',
            'coupon.view', 'coupon.create', 'coupon.update', 'review.manage',
        ],
        'warehouse' => [
            'import-receipt.view', 'import-receipt.create', 'import-receipt.update',
            'inventory.view', 'inventory.adjust',
        ],
        'catalog' => [
            'product.view', 'product.create', 'product.update',
            'category.view', 'category.create', 'category.update',
            'brand.view', 'brand.create', 'brand.update',
            'attribute.view', 'attribute.create', 'attribute.update', 'content.manage',
        ],
        'customer' => [],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed(RolePermissionSeeder::class);
    }

    private function account(string $role): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);

        return $user;
    }

    private function assertEffective(User $user, array $expected, string $context): void
    {
        $user = $user->fresh();
        $this->assertEqualsCanonicalizing($expected, $user->getAllPermissions()->pluck('name')->all(), $context);
        foreach (self::MATRIX['admin'] as $ability) {
            $allowed = in_array($ability, $expected, true);
            $this->assertSame($allowed, $user->can($ability), "$context / Gate / $ability");
            $this->assertSame($allowed, $user->hasPermissionTo($ability), "$context / Spatie / $ability");
        }
    }

    public function test_each_individual_grant_then_revocation_is_exact(): void
    {
        $this->actingAs($this->account('admin'));
        $staff = $this->account('staff');
        $url = route('admin.users.permissions', $staff);
        foreach (self::MATRIX['admin'] as $ability) {
            $id = Permission::findByName($ability, 'web')->id;
            $this->patch($url, ['mode' => 'custom', 'permissions' => [$id]])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertEffective($staff, [$ability], "grant $ability");
            $this->patch($url, ['mode' => 'custom'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertTrue($staff->fresh()->permissions_override);
            $this->assertEffective($staff, [], "revoke $ability");
        }
    }

    public function test_all_role_grants_match_the_expected_sets_before_and_after_reseeding(): void
    {
        foreach ([1, 2] as $pass) {
            if ($pass === 2) {
                $this->seed(RolePermissionSeeder::class);
            }
            $this->assertEqualsCanonicalizing(self::MATRIX['admin'], Permission::where('guard_name', 'web')->pluck('name')->all());
            $this->assertEqualsCanonicalizing(array_keys(self::MATRIX), Role::where('guard_name', 'web')->pluck('name')->all());
            foreach (self::MATRIX as $role => $expected) {
                $actual = Role::findByName($role, 'web')->permissions->pluck('name')->all();
                $this->assertEqualsCanonicalizing($expected, $actual, $role);
                $this->assertEffective($this->account($role), $expected, "$role / pass $pass");
            }
        }
    }

    public function test_assignment_and_restore_remove_stale_grants(): void
    {
        $this->actingAs($this->account('admin'));
        foreach (['staff', 'sales', 'warehouse', 'catalog'] as $source) {
            foreach (['staff', 'sales', 'warehouse', 'catalog', 'admin'] as $target) {
                $user = $this->account($source);
                $url = route('admin.users.permissions', $user);
                $custom = ['mode' => 'custom', 'permissions' => [Permission::findByName('supplier.manage', 'web')->id]];
                $this->patch($url, $custom)->assertRedirect()->assertSessionHasNoErrors();
                $this->assertEffective($user, ['supplier.manage'], "custom $source");
                $this->patch($url, ['mode' => 'role'])->assertRedirect()->assertSessionHasNoErrors();
                $this->assertEffective($user, self::MATRIX[$source], "restore $source");
                $this->patch($url, $custom)->assertRedirect()->assertSessionHasNoErrors();
                $this->patch(route('admin.users.role', $user), ['role' => $target])
                    ->assertRedirect()->assertSessionHasNoErrors();
                $user = $user->fresh();
                $this->assertSame([$target], $user->getRoleNames()->all());
                $this->assertFalse($user->permissions_override);
                $this->assertTrue($user->getDirectPermissions()->isEmpty());
                $this->assertEffective($user, self::MATRIX[$target], "$source -> $target");
            }
        }
    }

    public function test_admin_routes_require_exactly_the_expected_middleware(): void
    {
        $rules = [];
        $add = static function (string $names, string ...$guards) use (&$rules): void {
            foreach (explode(' ', $names) as $name) {
                $rules['admin.'.$name] = array_map(static fn ($g) => 'permission:'.$g, $guards);
            }
        };
        $add('dashboard', 'dashboard.view');
        $add('products.generate-description products.variants.store', 'product.create');
        $add('products.variants.update', 'product.update');
        $add('products.variants.destroy', 'product.delete');
        $add('coupons.usages', 'coupon.view');
        foreach (['products' => 'product', 'categories' => 'category', 'brands' => 'brand',
            'attributes' => 'attribute', 'coupons' => 'coupon', 'import_receipts' => 'import-receipt'] as $resource => $key) {
            $add("$resource.index", "$key.view");
            $add("$resource.create $resource.store", "$key.create");
            $add("$resource.edit $resource.update", "$key.update");
            $add("$resource.destroy", "$key.delete");
        }
        $add('import_receipts.show import-receipts.print', 'import-receipt.view');
        $add('import_receipts.confirm', 'import-receipt.approve');
        $add('import_receipts.cancel', 'import-receipt.cancel');
        $add('inventories.index', 'inventory.view');
        $add('inventories.create inventories.store', 'inventory.adjust');
        $add('orders.index orders.show orders.invoice', 'order.view');
        $add('orders.updateStatus', 'order.update|order.cancel');
        $add('orders.returns.index orders.returns.show orders.returns.approve orders.returns.reject orders.returns.markRefunded orders.updatePaymentStatus orders.refund', 'order.refund');
        $add('users.index', 'user.view');
        $add('users.edit users.update', 'user.update');
        $add('users.create users.store users.role users.permissions', 'user.update', 'role.update');
        $add('reviews.index reviews.hide reviews.show', 'review.manage');
        foreach (['banners', 'faqs', 'pages', 'post_categories', 'posts', 'warehouses', 'suppliers'] as $resource) {
            $permission = match ($resource) {
                'warehouses' => 'warehouse.manage',
                'suppliers' => 'supplier.manage',
                default => 'content.manage',
            };
            foreach (['index', 'create', 'store', 'edit', 'update', 'destroy'] as $action) {
                $add("$resource.$action", $permission);
            }
        }
        foreach (['index', 'read-all', 'read'] as $action) {
            $rules['admin.notifications.'.$action] = ['role:admin|staff|sales|catalog|warehouse'];
        }

        foreach (app('router')->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'admin/')) {
                continue;
            }
            $name = $route->getName();
            $this->assertNotNull($name, $route->uri());
            $this->assertArrayHasKey($name, $rules);
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth', $middleware, $name);
            $guards = preg_grep('/^(permission|role|role_or_permission|can):/', $middleware);
            $this->assertEqualsCanonicalizing($rules[$name], array_values($guards), $name);
            unset($rules[$name]);
        }
        $this->assertSame([], $rules, 'Missing admin routes');
    }
}
