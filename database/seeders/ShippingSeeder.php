<?php

namespace Database\Seeders;

use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Support\Shipping\ProvinceRegistry;
use Illuminate\Database\Seeder;

// Mục đích: tạo khu vực giao hàng và các mức phí.
// Phụ thuộc: không.
class ShippingSeeder extends Seeder
{
    public function run(): void
    {
        ShippingRate::where('name', 'Hỏa tốc')->delete(); // xoá rate cũ

        $zones = [
            [
                'code' => 'MB',
                'name' => 'Miền Bắc',
                'provinces' => ProvinceRegistry::REGIONS['MB'],
                'description' => 'Giao hàng khu vực miền Bắc',
                'sort_order' => 1,
                'rates' => [
                    ['name' => 'Tiêu chuẩn', 'fee' => 40000, 'min_days' => 2, 'max_days' => 4, 'min_val' => 0,      'max_val' => null, 'min_kg' => 0, 'max_kg' => null, 'sort' => 1],
                    ['name' => 'Nhanh',      'fee' => 70000, 'min_days' => 1, 'max_days' => 2, 'min_val' => 500000, 'max_val' => null, 'min_kg' => 0, 'max_kg' => null, 'sort' => 2],
                ],
            ],
            [
                'code' => 'MT',
                'name' => 'Miền Trung',
                'provinces' => ProvinceRegistry::REGIONS['MT'],
                'description' => 'Giao hàng khu vực miền Trung',
                'sort_order' => 2,
                'rates' => [
                    ['name' => 'Tiêu chuẩn', 'fee' => 35000, 'min_days' => 3, 'max_days' => 5, 'min_val' => 0,       'max_val' => null, 'min_kg' => 0, 'max_kg' => null, 'sort' => 1],
                    ['name' => 'Nhanh',      'fee' => 60000, 'min_days' => 2, 'max_days' => 3, 'min_val' => 1000000, 'max_val' => null, 'min_kg' => 0, 'max_kg' => null, 'sort' => 2],
                ],
            ],
            [
                'code' => 'MN',
                'name' => 'Miền Nam',
                'provinces' => ProvinceRegistry::REGIONS['MN'],
                'description' => 'Giao hàng khu vực miền Nam',
                'sort_order' => 3,
                'rates' => [
                    ['name' => 'Tiêu chuẩn', 'fee' => 20000, 'min_days' => 2, 'max_days' => 4, 'min_val' => 0,      'max_val' => null, 'min_kg' => 0, 'max_kg' => null, 'sort' => 1],
                    ['name' => 'Nhanh',      'fee' => 40000, 'min_days' => 1, 'max_days' => 2, 'min_val' => 500000, 'max_val' => null, 'min_kg' => 0, 'max_kg' => null, 'sort' => 2],
                ],
            ],
        ];

        foreach ($zones as $z) {
            $zone = ShippingZone::updateOrCreate(
                ['code' => $z['code']],
                [
                    'name' => $z['name'],
                    'provinces' => $z['provinces'],
                    'description' => $z['description'],
                    'is_active' => true,
                    'sort_order' => $z['sort_order'],
                ]
            );

            foreach ($z['rates'] as $r) {
                ShippingRate::updateOrCreate(
                    ['zone_id' => $zone->id, 'name' => $r['name']],
                    [
                        'fee' => $r['fee'],
                        'estimated_days_min' => $r['min_days'],
                        'estimated_days_max' => $r['max_days'],
                        'min_order_value' => $r['min_val'],
                        'max_order_value' => $r['max_val'],
                        'min_weight_gram' => $r['min_kg'],
                        'max_weight_gram' => $r['max_kg'],
                        'is_active' => true,
                        'sort_order' => $r['sort'],
                    ]
                );
            }
        }

        $this->command->info('✅ ShippingSeeder: ' . ShippingZone::count() . ' zones, ' . ShippingRate::count() . ' rates (đã set min/max order_value + weight_gram).');
    }
}
