<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Mục đích: tạo staff, warehouse, sales, catalog và 8 customer factory cho dữ liệu demo.
// Phụ thuộc: RolePermissionSeeder.
class DemoBaseUserSeeder extends Seeder
{
    private const CUSTOMER_COUNT = 8;

    public function run(): void
    {
        $staff = User::firstOrCreate(
            ['email' => 'staff@gmail.com'],
            [
                'full_name' => 'Nhân viên',
                'phone' => '0900000002',
                'password' => Hash::make('password'),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $staff->syncRoles('staff');

        $warehouse = User::firstOrCreate(
            ['email' => 'warehouse@gmail.com'],
            [
                'full_name' => 'Nhân viên kho',
                'phone' => '0900000005',
                'password' => Hash::make('password'),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
        $warehouse->syncRoles('warehouse');

        $this->call(RoleAccountSeeder::class);

        for ($customerNumber = 1; $customerNumber <= self::CUSTOMER_COUNT; $customerNumber++) {
            $email = "factory-customer{$customerNumber}@gmail.com";
            $customerData = User::factory()->make([
                'email' => $email,
            ])->getAttributes();

            $customer = User::firstOrCreate(
                ['email' => $email],
                $customerData
            );
            $customer->syncRoles('customer');
        }
    }
}
