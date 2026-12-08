<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_save_a_shipping_address_without_a_phone_number(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('addresses.store'), [
            'recipient_name' => 'Test User',
            'label' => 'Nhà',
            'address_line' => '12 Test Street',
            'ward' => 'Ward 1',
            'district' => 'District 1',
            'province' => 'TP. Hồ Chí Minh',
            'is_default' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('addresses', [
            'user_id' => $user->id,
            'address_line' => '12 Test Street',
            'recipient_phone' => null,
        ]);
    }

    public function test_user_cannot_save_an_address_with_a_province_outside_the_34_units(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('addresses.store'), [
            'recipient_name' => 'Test User',
            'address_line' => '12 Test Street',
            'province' => 'Ho Chi Minh City',
        ])->assertSessionHasErrors('province');

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_quick_add_returns_the_saved_address_as_json(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('addresses.store'), [
            'recipient_name' => 'Test User',
            'address_line' => '12 Test Street',
            'province' => 'Cần Thơ',
        ])
            ->assertCreated()
            ->assertJsonPath('address.recipient_name', 'Test User')
            ->assertJsonPath('address.province', 'Cần Thơ')
            ->assertJsonPath('address.full_address', fn (string $fullAddress): bool => str_contains($fullAddress, '12 Test Street'));

        $this->assertDatabaseHas('addresses', [
            'user_id' => $user->id,
            'address_line' => '12 Test Street',
        ]);
    }
}
