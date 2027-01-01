<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_install_has_permissions_without_accounts_or_store_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseHas('roles', ['name' => 'admin']);
        $this->assertDatabaseHas('permissions', ['name' => 'dashboard.view']);
        foreach (['users', 'products', 'orders', 'warehouses', 'shipping_rates', 'payment_transactions'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->expectException(LogicException::class);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_demo_reconciles_sales_with_inventory_payments_and_dashboard(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 23)->startOfDay());
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('orders', 380);
        $this->assertSame(64, User::role('customer')->count());
        $this->assertFalse(User::role('admin')->exists());
        $this->assertDatabaseMissing('product_variants', ['sku' => 'MTS-TEST-VNPAY-001']);
        foreach (['paid', 'failed', 'expired'] as $status) {
            $this->assertDatabaseHas('payment_transactions', ['status' => $status]);
        }
        foreach (['refunded', 'partially_refunded'] as $status) {
            $this->assertDatabaseHas('orders', ['payment_status' => $status]);
        }
        foreach ([
            'select id from orders o where total<>subtotal+shipping_fee-discount_amount or subtotal<>(select sum(line_total) from order_items where order_id=o.id)',
            'select o.id from orders o join users u on u.id=o.user_id where u.created_at>o.placed_at',
            "select id from orders o where payment_method='vnpay' and not exists(select 1 from payment_transactions where order_id=o.id and amount=o.total and reference like 'DEMO-%')",
            "select id from orders o where (status in ('pending','confirmed')) <> exists(select 1 from stock_reservations where order_id=o.id and status='held')",
            'select id from orders o where not exists(select 1 from order_status_history where order_id=o.id and to_status=o.status)',
            'select id from orders o where total<(select sum(amount) from order_refunds where order_id=o.id)',
            'select id from coupons c where used_count<>(select count(*) from coupon_usages where coupon_id=c.id) or used_count>usage_limit',
            "select id from products p where rating_count<>(select count(*) from reviews where product_id=p.id and is_visible=1) or sold_count<>coalesce((select sum(quantity) from order_items i join orders o on o.id=i.order_id where o.status='completed' and i.product_id=p.id),0)",
            "select id from reviews r where not exists(select 1 from order_items i join orders o on o.id=i.order_id where o.status='completed' and o.id=r.order_id and o.user_id=r.user_id and i.product_id=r.product_id)",
            "select i.id from order_items i join orders o on o.id=i.order_id where o.status in ('completed','shipping') and coalesce(unit_cost,0)=0",
        ] as $sql) {
            $this->assertSame([], DB::select($sql), $sql);
        }
        $this->artisan('inventory:check')->assertSuccessful();
        $net = DB::table('orders')->where('status', 'completed')->where('payment_status', '<>', 'unpaid')->sum('total') - DB::table('order_refunds')->sum('amount');
        $this->actingAs(User::factory()->create()->assignRole('admin'))->get('/admin/dashboard?period=custom&from=2026-01-01&to=2026-12-23')->assertOk()->assertSee('Bản demo')->assertViewHas('revenueData', fn ($values) => count($values) === 12 && min($values) > 0 && array_sum($values) == $net);
        $this->expectException(LogicException::class);
        $this->seed(DemoSeeder::class);
    }
}
