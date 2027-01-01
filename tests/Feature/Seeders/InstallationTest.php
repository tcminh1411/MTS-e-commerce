<?php

namespace Tests\Feature\Seeders;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
