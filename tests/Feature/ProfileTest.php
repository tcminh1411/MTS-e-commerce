<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response
            ->assertOk()
            ->assertSee('Hiện mật khẩu', false)
            ->assertSee('Thông tin hồ sơ')
            ->assertSee('Số điện thoại')
            ->assertSee('Cập nhật mật khẩu')
            ->assertSee('Xóa tài khoản')
            ->assertDontSee('Profile Information');

        $this->assertSame(4, substr_count($response->getContent(), 'Hiện mật khẩu'));
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'full_name' => 'Test User',
                'email' => 'test@example.com',
                'phone' => '0912345678',
                'gender' => 'male',
                'birthday' => '1995-06-15',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->full_name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertSame('0912345678', $user->phone);
        $this->assertSame('male', $user->gender);
        $this->assertSame('1995-06-15', $user->birthday?->format('Y-m-d'));
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_rejects_a_phone_number_already_in_use(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create(['phone' => '0912345678']);

        $response = $this->actingAs($user)->patch('/profile', [
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => $otherUser->phone,
        ]);

        $response->assertSessionHasErrors([
            'phone' => 'Số điện thoại này đã được sử dụng.',
        ]);
        $this->assertSame($user->phone, $user->fresh()->phone);
    }

    public function test_profile_requires_a_phone_number(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->patch('/profile', [
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => '',
        ]);

        $response->assertSessionHasErrors([
            'phone' => 'Vui lòng nhập số điện thoại.',
        ]);
        $this->assertNotSame('', $user->fresh()->phone);
    }

    public function test_avatar_can_be_uploaded(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'full_name' => 'Test User',
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertNotNull($user->avatar_url);
        Storage::disk('public')->assertExists($user->avatar_url);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'full_name' => 'Test User',
                'email' => $user->email,
                'phone' => $user->phone,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
