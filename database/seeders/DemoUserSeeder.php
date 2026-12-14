<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    private const CUSTOMER_COUNT = 40;

    public function run(): void
    {
        $names = [
            'Nguyễn Minh Anh', 'Trần Gia Bảo', 'Lê Thu Hà', 'Phạm Quốc Huy', 'Võ Thanh Tùng',
            'Đặng Ngọc Lan', 'Hoàng Đức Anh', 'Bùi Thảo My', 'Dương Hữu Phước', 'Lý Khánh Vy',
        ];

        $password = Hash::make('password');
        $now = now();
        $currentMonth = $now->copy()->startOfMonth();

        for ($i = 1; $i <= self::CUSTOMER_COUNT; $i++) {
            $email = "customer{$i}@gmail.com";
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'full_name' => $names[($i - 1) % count($names)].' '.(($i - 1) % 4 + 1),
                    'phone' => '09'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                    'password' => $password,
                    'status' => 'active',
                    'email_verified_at' => $currentMonth,
                ]
            );
            $user->syncRoles('customer');

            if (! $user->wasRecentlyCreated) {
                continue;
            }

            $monthOffset = $i <= 20 ? 1 : 0;
            $createdAt = $currentMonth->copy()->subMonth($monthOffset)->addDays(($i % 28));
            $createdAt->setTime(random_int(7, 21), random_int(0, 59), 0);

            if ($createdAt->gt($now)) {
                $createdAt = $now->copy();
            }

            DB::table('users')->where('id', $user->id)->update([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
                'email_verified_at' => $createdAt,
            ]);
        }
    }
}
