<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response
            ->assertOk()
            ->assertSee('Hiện mật khẩu', false)
            ->assertSee('Tiếp tục với Google');

        $this->assertSame(1, substr_count($response->getContent(), 'Hiện mật khẩu'));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertNotNull($user->fresh()->last_login_at, 'last_login_at phải được cập nhật khi login thành công');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_users_can_be_redirected_to_google_for_authentication(): void
    {
        Socialite::fake('google');

        $response = $this->get(route('google.redirect'));

        $response->assertRedirect('https://socialite.fake/google/authorize');
    }

    public function test_google_callback_creates_a_verified_user_and_logs_them_in(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-123',
            'name' => 'Google Customer',
            'email' => 'CUSTOMER@example.com',
            'email_verified' => true,
        ]));

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('dashboard', absolute: false));
        $user = User::where('email', 'customer@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('Google Customer', $user->full_name);
        $this->assertSame('active', $user->status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->last_login_at);
        $this->assertModelExists($user);
    }

    public function test_google_callback_links_an_existing_account_with_the_verified_email(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'full_name' => 'Existing Customer',
        ]);
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-existing',
            'email' => 'existing@example.com',
            'email_verified' => true,
        ]));

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-existing', $user->fresh()->google_id);
        $this->assertSame('Existing Customer', $user->fresh()->full_name);
    }

    public function test_google_callback_rejects_an_unverified_email(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-unverified',
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]));

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_google_callback_does_not_log_in_an_inactive_account(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@example.com',
            'status' => 'inactive',
        ]);
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-inactive',
            'email' => 'inactive@example.com',
            'email_verified' => true,
        ]));

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => null,
            'status' => 'inactive',
        ]);
    }

    public function test_google_callback_rejects_an_email_linked_to_another_google_account(): void
    {
        $user = User::factory()->create(['email' => 'linked@example.com']);
        $user->forceFill(['google_id' => 'google-original'])->save();
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-different',
            'email' => 'linked@example.com',
            'email_verified' => true,
        ]));

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame('google-original', $user->fresh()->google_id);
    }

    public function test_google_callback_rejects_an_identity_with_an_email_owned_by_another_account(): void
    {
        $googleAccount = User::factory()->create(['email' => 'google-owner@example.com']);
        $googleAccount->forceFill(['google_id' => 'google-identity'])->save();
        $emailOwner = User::factory()->create(['email' => 'email-owner@example.com']);
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-identity',
            'email' => 'email-owner@example.com',
            'email_verified' => true,
        ]));

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame('google-owner@example.com', $googleAccount->fresh()->email);
        $this->assertNull($emailOwner->fresh()->google_id);
    }

    public function test_google_callback_does_not_log_in_a_soft_deleted_account(): void
    {
        $user = User::factory()->create(['email' => 'deleted@example.com']);
        $user->delete();
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-deleted',
            'email' => 'deleted@example.com',
            'email_verified' => true,
        ]));

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => null,
        ]);
    }

    public function test_google_callback_returns_to_login_when_the_user_cancels(): void
    {
        Socialite::fake('google');

        $response = $this->get(route('google.callback', ['error' => 'access_denied']));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_google_callback_returns_to_login_when_the_state_is_invalid(): void
    {
        Socialite::fake('google');

        $response = $this->get(route('google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
