<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = [
            ['code' => 'TPHCM-01', 'name' => 'Kho Tổng TP. Hồ Chí Minh', 'address' => 'Khu công nghiệp Linh Trung, TP. Thủ Đức, TP. Hồ Chí Minh', 'phone' => '0903100001'],
            ['code' => 'BD-01', 'name' => 'Kho Miền Đông - Bình Dương', 'address' => 'Khu công nghiệp Sóng Thần, Dĩ An, Bình Dương', 'phone' => '0903100002'],
            ['code' => 'CT-01', 'name' => 'Kho Miền Tây - Cần Thơ', 'address' => 'Khu công nghiệp Trà Nóc, Cái Răng, Cần Thơ', 'phone' => '0903100003'],
        ];

        foreach ($warehouses as $data) {
            Warehouse::updateOrCreate(
                ['code' => $data['code']],
                [...$data, 'is_active' => true]
            );
        }
    }
}
