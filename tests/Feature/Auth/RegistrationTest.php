<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSee('Hiện mật khẩu', false);

        $this->assertSame(2, substr_count($response->getContent(), 'Hiện mật khẩu'));
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'full_name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '0907654321',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_requires_a_phone_number(): void
    {
        $this->post('/register', [
            'full_name' => 'Test User',
            'email' => 'missing-phone@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors([
            'phone' => 'Vui lòng nhập số điện thoại.',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'missing-phone@example.com',
        ]);
    }

    public function test_registration_saves_a_phone_number(): void
    {
        $this->post('/register', [
            'full_name' => 'Test User',
            'email' => 'phone@example.com',
            'phone' => '0901234567',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'phone@example.com',
            'phone' => '0901234567',
        ]);
    }

    public function test_registration_rejects_a_phone_number_already_in_use(): void
    {
        User::factory()->create(['phone' => '0901234567']);

        $this->post('/register', [
            'full_name' => 'Test User',
            'email' => 'duplicate-phone@example.com',
            'phone' => '0901234567',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors([
            'phone' => 'Số điện thoại này đã được sử dụng.',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'duplicate-phone@example.com',
        ]);
    }
}
