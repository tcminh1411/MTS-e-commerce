<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;

class DemoSeeder extends Seeder
{
    protected bool $useCatalog = false;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Demo chỉ dùng trong local hoặc testing.');
        }

        $clock = Carbon::getTestNow();
        $end = now()->toImmutable();
        $previous = Auth::user();
        try {
            DB::transaction(function () use ($end) {
                $empty = [
                    'roles',
                    'users',
                    'payment_transactions',
                    'stock_reservations',
                    'order_refunds',
                    'return_requests',
                    'orders',
                    'coupons',
                    'inventories',
                    'stock_movements',
                    'import_receipts',
                    'reviews',
                    'carts',
                    'stock_alerts',
                    'order_number_sequences',
                ];
                if (! $this->useCatalog) {
                    $empty = [...$empty, 'products', 'categories', 'brands', 'warehouses', 'suppliers', 'shipping_zones', 'attributes', 'posts', 'post_categories', 'faqs', 'pages', 'banners'];
                }
                foreach ($empty as $table) {
                    if (DB::table($table)->exists()) {
                        throw new LogicException("Demo cần database mới. Bảng {$table} đã có dữ liệu.");
                    }
                }
                Carbon::setTestNow($end->startOfMonth()->subMonths(13));
                $this->call(ProductionSeeder::class);
                if (! $this->useCatalog) {
                    $this->call([ShippingSeeder::class, WarehouseSeeder::class, AttributeSeeder::class, DemoCatalogSeeder::class, DemoProductSeeder::class]);
                }
                if (DB::table('products')->where('sku', 'MTS-TEST-VNPAY-001')->orWhere('sold_count', '<>', 0)->orWhere('rating_count', '<>', 0)->orWhere('rating_avg', '<>', 0)->exists()
                    || DB::table('product_variants')->where('sku', 'MTS-TEST-VNPAY-001')->orWhere('stock', '<>', 0)->orWhere('reserved_stock', '<>', 0)->exists()) {
                    throw new LogicException('Catalog còn sản phẩm Sandbox hoặc số dư cũ.');
                }
                $password = Hash::make(Str::random(64));
                $actor = User::create([
                    'full_name' => 'Nhân viên mô phỏng',
                    'email' => 'operator@demo.example.test',
                    'password' => $password,
                    'status' => 'inactive',
                ]);
                $actor->assignRole('staff');
                Auth::setUser($actor);
                $buyers = collect();
                foreach (range(1, 64) as $i) {
                    Carbon::setTestNow($end->startOfMonth()->subMonths(11 - intdiv($i - 1, 6)));
                    $buyer = User::create([
                        'full_name' => 'Khách demo '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                        'phone' => sprintf('090000%04d', $i),
                        'email' => "buyer{$i}@demo.example.test",
                        'password' => $password,
                        'status' => 'active',
                    ]);
                    $buyer->assignRole('customer');
                    $buyers->push($buyer);
                }
                Carbon::setTestNow($end->startOfMonth()->subMonths(13));
                app(DemoSales::class)->generate($buyers, $actor, $end);
                Carbon::setTestNow($end);
                if (! $this->useCatalog) {
                    $this->call([DemoFaqSeeder::class, DemoBannerSeeder::class, DemoPageSeeder::class, DemoPostCategorySeeder::class, DemoPostSeeder::class]);
                }
            });
        } finally {
            Carbon::setTestNow($clock);
            $previous ? Auth::setUser($previous) : Auth::forgetUser();
        }
    }
}
