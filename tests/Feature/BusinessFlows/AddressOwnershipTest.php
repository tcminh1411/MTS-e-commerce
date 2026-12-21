<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function add(User $user, string $line, array $extra = []): Address
    {
        $this->actingAs($user)->post(route('addresses.store'), $extra + [
            'recipient_name' => 'Customer', 'address_line' => $line, 'province' => 'TP. Hồ Chí Minh',
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status');

        return $user->addresses()->where('address_line', $line)->sole();
    }

    public function test_checkout_ignores_spoofed_owner_and_only_replaces_own_default(): void
    {
        $buyer = User::factory()->create();
        $other = User::factory()->create();
        $foreign = $this->add($other, 'Other');
        $first = $this->add($buyer, 'Home', ['user_id' => $other->id]);
        $this->assertTrue($first->is_default);
        $work = $this->add($buyer, 'Work', ['from' => 'checkout', 'is_default' => true]);
        $this->assertTrue($work->is_default);
        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($foreign->fresh()->is_default);
        $this->assertSame(1, $other->addresses()->count());
    }

    public function test_deleting_default_promotes_newest_remaining_address_only(): void
    {
        $buyer = User::factory()->create();
        $home = $this->add($buyer, 'Home');
        $work = $this->add($buyer, 'Work');
        $latest = $this->add($buyer, 'Latest');
        $this->post(route('addresses.default', $work))->assertRedirect();
        $this->assertTrue($buyer->defaultAddress()->sole()->is($work));
        $this->delete(route('addresses.destroy', $work))->assertRedirect();
        $this->assertModelMissing($work);
        $this->assertTrue($buyer->defaultAddress()->sole()->is($latest));
        $this->delete(route('addresses.destroy', $home))->assertRedirect();
        $this->assertTrue($buyer->defaultAddress()->sole()->is($latest));
        $this->delete(route('addresses.destroy', $latest))->assertRedirect();
        $this->assertFalse($buyer->addresses()->exists());
    }

    public function test_foreign_address_cannot_be_selected_or_deleted(): void
    {
        $owner = User::factory()->create();
        $home = $this->add($owner, 'Home');
        $work = $this->add($owner, 'Work');
        $buyer = User::factory()->create();
        $mine = $this->add($buyer, 'Mine');
        $this->post(route('addresses.default', $work))->assertForbidden();
        $this->delete(route('addresses.destroy', $home))->assertForbidden();
        $this->assertTrue($owner->defaultAddress()->sole()->is($home));
        $this->assertTrue($buyer->defaultAddress()->sole()->is($mine));
        $this->assertFalse($work->fresh()->is_default);
    }
}
