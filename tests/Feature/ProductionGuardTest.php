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

    public function test_check_rejects_unsafe_settings_without_printing_secrets(): void
    {
        config(['app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://example.test', 'session.secure' => true, 'session.driver' => 'database', 'cache.default' => 'database', 'queue.default' => 'database', 'mail.default' => 'smtp', 'trustedproxy.proxies' => '10.0.0.1', 'vnpay.url' => 'https://gateway.example.test/pay', 'vnpay.tmn_code' => 'merchant', 'vnpay.hash_secret' => 'private-value', 'vnpay.return_url' => 'https://example.test/vnpay/return', 'vnpay.ipn_url' => 'https://example.test/vnpay/ipn']);
        $this->artisan('production:check')->assertSuccessful()->doesntExpectOutputToContain('private-value');
        foreach (['10.0.0.1/0', '2001:db8::/0', '10.0.0.1,invalid', '::1/129'] as $proxy) {
            config(['trustedproxy.proxies' => $proxy]);
            $this->artisan('production:check')->expectsOutputToContain('TRUSTED_PROXIES')->assertFailed();
        }
        config(['trustedproxy.proxies' => '10.0.0.0/8, 2001:db8::/32']);
        $this->artisan('production:check')->assertSuccessful();
        config(['trustedproxy.proxies' => [], 'session.same_site' => 'none', 'vnpay.ipn_url' => 'https://other.test/vnpay/ipn']);
        $this->artisan('production:check')->expectsOutputToContain('SESSION_SAME_SITE')->expectsOutputToContain('VNPAY_IPN_URL')->assertFailed();
        config(['session.same_site' => 'lax', 'vnpay.ipn_url' => 'https://example.test/vnpay/ipn']);
        $this->artisan('production:check')->assertSuccessful();
        config(['app.debug' => true, 'trustedproxy.proxies' => '*', 'vnpay.url' => 'https://sandbox.example.test']);
        $this->artisan('production:check')->expectsOutputToContain('APP_DEBUG')->expectsOutputToContain('TRUSTED_PROXIES')->expectsOutputToContain('VNPAY_URL')->doesntExpectOutputToContain('private-value')->assertFailed();
    }
}
