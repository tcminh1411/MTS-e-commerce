<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Mục đích: tạo tài khoản quản lý cho các cụm vai trò Bán hàng (sales) và Sản phẩm & nội dung (catalog).
// Phụ thuộc: RolePermissionSeeder. Cụm Kho vận dùng warehouse@gmail.com và cụm Quản trị dùng admin@gmail.com.
class RoleAccountSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['email' => 'sales@gmail.com', 'full_name' => 'Nhân viên bán hàng', 'phone' => '0900000006', 'role' => 'sales'],
            ['email' => 'catalog@gmail.com', 'full_name' => 'Nhân viên sản phẩm', 'phone' => '0900000007', 'role' => 'catalog'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'full_name' => $account['full_name'],
                    'phone' => $account['phone'],
                    'password' => Hash::make('password'),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles($account['role']);
        }
    }
}
