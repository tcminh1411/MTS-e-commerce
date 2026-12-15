<?php

namespace Tests\Feature\Shop;

use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WishlistControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('wishlist.index'))->assertRedirect(route('login'));
    }

    public function test_toggle_adds_then_removes(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct();

        $this->actingAs($user)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($user)
            ->post(route('wishlist.toggle', $product))
            ->assertRedirect();

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_index_only_shows_users_products(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $p1 = $this->makeProduct(name: 'Mine');
        $p2 = $this->makeProduct(name: 'OtherUser');
        Wishlist::create(['user_id' => $user->id, 'product_id' => $p1->id]);
        Wishlist::create(['user_id' => $other->id, 'product_id' => $p2->id]);

        $this->actingAs($user)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('Mine')
            ->assertSee('aria-label="Thêm nhanh vào giỏ"', false)
            ->assertSee(route('cart.store'))
            ->assertDontSee('OtherUser');
    }

    public function test_json_toggle_reports_the_saved_state_and_count(): void
    {
        $url = route('wishlist.toggle', $this->makeProduct());
        $this->postJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->postJson($url)->assertOk()->assertJson(['ok' => true, 'active' => true, 'count' => 1]);
        $this->postJson($url)->assertOk()->assertJson(['ok' => true, 'active' => false, 'count' => 0]);
    }

    public function test_wishlist_count_and_pagination_ignore_hidden_and_soft_deleted_products_after_login(): void
    {
        $user = User::factory()->create();
        $visible = $this->makeProduct('Visible');
        $hidden = $this->makeProduct('Hidden');
        $deleted = $this->makeProduct('Deleted');

        foreach ([$hidden, $deleted] as $product) {
            Wishlist::create(['user_id' => $user->id, 'product_id' => $product->id]);
        }
        $hidden->update(['status' => 'inactive']);
        $deleted->delete();

        $url = route('wishlist.toggle', $visible);
        $this->postJson($url)->assertUnauthorized();
        $this->actingAs($user);
        $this->postJson($url)->assertOk()->assertJson(['active' => true, 'count' => 1]);
        $this->get(route('wishlist.index'))->assertOk()
            ->assertViewHas('items', fn ($items) => $items->total() === 1
                && $items->first()->product_id === $visible->id);

        $this->postJson($url)->assertOk()->assertJson(['active' => false, 'count' => 0]);
        $this->get(route('wishlist.index'))->assertOk()
            ->assertViewHas('items', fn ($items) => $items->total() === 0);
        $this->assertSame(2, Wishlist::where('user_id', $user->id)->count());
    }

    private function makeProduct(string $name = 'P'): Product
    {
        return Product::create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(6),
            'status' => 'active',
            'price' => 100000,
        ]);
    }
}
