<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\OrderRefundService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_dashboard_revenue_excludes_refunded_orders(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $paidOrder = $this->makeOrder(40000, 'paid');
        $refundedOrder = $this->makeOrder(100000, 'refunded');
        OrderItem::create([
            'order_id' => $paidOrder->id,
            'product_name' => 'Paid product',
            'unit_price' => 20000,
            'quantity' => 2,
            'line_total' => 40000,
        ]);
        OrderItem::create([
            'order_id' => $refundedOrder->id,
            'product_name' => 'Refunded product',
            'unit_price' => 100000,
            'quantity' => 7,
            'line_total' => 100000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalRevenue', 40_000)
            ->assertViewHas('totalOrders', 1)
            ->assertViewHas('totalProductsSold', 2)
            ->assertViewHas('topProductsLabels', ['Paid product'])
            ->assertViewHas('topProductsData', [2])
            ->assertViewHas(
                'revenueData',
                fn (array $revenueData): bool => in_array(40000, $revenueData, true)
                    && ! in_array(100000, $revenueData, true)
            );
    }

    private function makeOrder(int $total, string $paymentStatus): Order
    {
        return Order::create([
            'order_number' => 'ORD-'.Str::upper(Str::random(10)),
            'status' => 'completed',
            'payment_status' => $paymentStatus,
            'payment_method' => 'cod',
            'subtotal' => $total,
            'discount_amount' => 0,
            'shipping_fee' => 0,
            'total' => $total,
            'shipping_rate_name' => 'Standard',
            'recipient_name' => 'Test customer',
            'recipient_phone' => '0900000000',
            'shipping_address' => 'Test address',
            'placed_at' => now(),
        ]);
    }

    public function test_reversed_dates_include_both_days_and_use_actual_shipping_costs_by_day(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        foreach (['2026-12-31 00:00:00' => 12000, '2027-01-01 23:59:59' => 5000] as $date => $cost) {
            $order = $this->makeOrder(40000, 'paid');
            $order->update(['placed_at' => $date]);
            $line = $order->items()->create(['product_name' => 'Phone', 'unit_price' => 20000, 'quantity' => 2, 'line_total' => 40000]);
            $line->unit_cost = $cost;
            $line->save();
        }
        $this->actingAs($admin)->get(route('admin.dashboard', ['period' => 'custom', 'from' => '2027-01-01', 'to' => '2026-12-31']))
            ->assertOk()->assertViewHas('totalRevenue', 80000)->assertViewHas('totalCogs', 34000)
            ->assertViewHas('totalProfit', 46000)->assertViewHas('profitData', [16000, 30000])
            ->assertViewHas('revenueData', [40000, 40000])->assertViewHas('userLabels', ['31/12', '01/01']);
    }

    public function test_custom_months_cover_the_whole_period_and_refunds_reduce_the_original_sale(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($admin);
        $order = $this->makeOrder(40000, 'paid');
        $order->update(['placed_at' => '2026-12-31 23:59:59']);
        $this->travelTo(now()->setDate(2027, 1, 2));
        foreach (['A', 'B'] as $ref) {
            app(OrderRefundService::class)->record($order, 5000, $ref, 'Test');
        }
        $this->get(route('admin.dashboard', ['period' => 'custom', 'from' => '2025-12-31', 'to' => '2027-01-01']))
            ->assertOk()->assertViewHas('totalRevenue', 30000)->assertViewHas('totalOrders', 1)
            ->assertViewHas('revenueData', fn ($v) => count($v) === 14 && array_sum($v) === 30000 && $v[12] === 30000)
            ->assertViewHas('userLabels', fn ($v) => count($v) === 14 && $v[1] === '01/2026' && $v[13] === '01/2027');
        $this->get(route('admin.dashboard', ['period' => 'this_year']))->assertViewHas('totalRevenue', 0);
        $this->get(route('admin.dashboard', ['period' => 'last_month']))->assertViewHas('totalRevenue', 30000)
            ->assertViewHas('revenueData', fn ($v) => count($v) === 31 && $v[30] === 30000);
    }
}
