<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class ProductionGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seed_never_promotes_an_existing_account_or_allows_demo_data(): void
    {
        $user = User::factory()->create(['email' => 'admin@gmail.com']);
        $this->app['env'] = 'production';
        $this->artisan('db:seed', ['--class' => ProductionSeeder::class, '--force' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->hasRole('admin'));
        $this->assertDatabaseCount('users', 1);
        $this->artisan('demo:clean --force')->assertFailed();
        foreach (['UserSeeder', 'DemoSeeder', 'DemoProductSeeder', 'TestingSeeder', 'RoleAccountSeeder', 'CouponSeeder'] as $name) {
            try {
                app('Database\\Seeders\\'.$name);
                $this->fail($name);
            } catch (LogicException $e) {
                $this->assertStringContainsString('local', $e->getMessage());
            }
        }
    }

    public function test_bootstrap_creates_only_one_new_admin_and_never_reuses_an_account(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $buyer = User::factory()->create();
        $password = bin2hex(random_bytes(16));
        $create = fn ($email, $confirm) => $this->artisan('admin:bootstrap')
            ->expectsQuestion('Email', $email)->expectsQuestion('Mật khẩu', $password)->expectsQuestion('Nhập lại mật khẩu', $confirm);
        $create($buyer->email, $password)->assertFailed();
        $create('owner@example.test', 'wrong')->assertFailed();
        $create('owner@example.test', $password)->assertSuccessful();
        $create('another@example.test', $password)->assertFailed();
        $this->assertFalse($buyer->fresh()->hasRole('admin'));
        $owner = User::role('admin')->sole();
        $this->assertTrue(Hash::check($password, $owner->password));
        $this->assertDatabaseHas('admins', ['user_id' => $owner->id]);
        $this->assertDatabaseCount('users', 2);
    }
}
