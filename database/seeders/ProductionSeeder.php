<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('roles')->exists()) {
            throw new \LogicException('Vai trò đã tồn tại. Không ghi đè quyền hiện có.');
        }

        $this->call(RolePermissionSeeder::class);
    }
}
