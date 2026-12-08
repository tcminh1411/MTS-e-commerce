<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Database\Seeders\DemoBaseUserSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\TestingSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_permissions_are_synchronized_and_warehouse_access_is_limited(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $admin = Role::findByName('admin');
        $staff = Role::findByName('staff');
        $warehouse = Role::findByName('warehouse');
        $customer = Role::findByName('customer');

        $this->assertTrue($admin->hasPermissionTo('content.manage'));
        $this->assertTrue($admin->hasPermissionTo('category.delete'));
        $this->assertTrue($staff->hasPermissionTo('category.create'));
        $this->assertFalse($staff->hasPermissionTo('category.delete'));
        $this->assertFalse($staff->hasPermissionTo('import-receipt.approve'));
        $this->assertSame(
            [
                'import-receipt.create',
                'import-receipt.update',
                'import-receipt.view',
                'inventory.adjust',
                'inventory.view',
            ],
            $warehouse->permissions->pluck('name')->sort()->values()->all(),
        );
        $this->assertCount(0, $customer->permissions);
    }

    public function test_sales_and_catalog_roles_cover_only_their_menu_cluster(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $sales = Role::findByName('sales');
        $catalog = Role::findByName('catalog');

        $this->assertTrue($sales->hasPermissionTo('order.refund'));
        $this->assertTrue($sales->hasPermissionTo('coupon.create'));
        $this->assertTrue($sales->hasPermissionTo('review.manage'));
        $this->assertFalse($sales->hasPermissionTo('product.view'));
        $this->assertFalse($sales->hasPermissionTo('inventory.view'));

        $this->assertTrue($catalog->hasPermissionTo('product.update'));
        $this->assertTrue($catalog->hasPermissionTo('content.manage'));
        $this->assertFalse($catalog->hasPermissionTo('product.delete'));
        $this->assertFalse($catalog->hasPermissionTo('order.view'));
    }

    public function test_seeded_accounts_have_their_single_expected_role_and_rerun_safely(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(UserSeeder::class);
        $this->seed(DemoBaseUserSeeder::class);
        $this->seed(DemoBaseUserSeeder::class);

        $this->assertSame(
            ['admin'],
            User::where('email', 'admin@gmail.com')->firstOrFail()->getRoleNames()->all(),
        );
        $this->assertSame(
            ['staff'],
            User::where('email', 'staff@gmail.com')->firstOrFail()->getRoleNames()->all(),
        );
        $this->assertSame(
            ['warehouse'],
            User::where('email', 'warehouse@gmail.com')->firstOrFail()->getRoleNames()->all(),
        );
        $this->assertSame(
            ['sales'],
            User::where('email', 'sales@gmail.com')->firstOrFail()->getRoleNames()->all(),
        );
        $this->assertSame(
            ['catalog'],
            User::where('email', 'catalog@gmail.com')->firstOrFail()->getRoleNames()->all(),
        );
        $this->assertSame(13, User::query()->count());
    }

    public function test_warehouse_dashboard_redirects_to_inventory(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $warehouseUser = User::factory()->create();
        $warehouseUser->assignRole('warehouse');

        $this->actingAs($warehouseUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.inventories.index'));
    }

    public function test_testing_seeder_can_be_run_repeatedly(): void
    {
        $this->seed(TestingSeeder::class);
        $this->seed(TestingSeeder::class);

        $this->assertSame(
            ['admin'],
            User::where('email', 'admin@gmail.com')->firstOrFail()->getRoleNames()->all(),
        );
        $this->assertSame(
            ['customer'],
            User::where('email', 'customer@gmail.com')->firstOrFail()->getRoleNames()->all(),
        );
    }
}
