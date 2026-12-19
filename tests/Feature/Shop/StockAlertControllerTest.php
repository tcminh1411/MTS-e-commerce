<?php

namespace Tests\Feature\Shop;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockAlertControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_email(): void
    {
        $product = $this->makeProduct();

        $this->post(route('stock-alerts.store', $product), [
            'email' => 'buyer@example.com',
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $product->id,
            'email' => 'buyer@example.com',
            'variant_id' => null,
        ]);
    }

    public function test_validation_requires_valid_email(): void
    {
        $product = $this->makeProduct();

        $this->post(route('stock-alerts.store', $product), [
            'email' => 'not-an-email',
        ])->assertSessionHasErrors('email');
    }

    public function test_duplicate_registration_is_idempotent(): void
    {
        $product = $this->makeProduct();
        StockAlert::create([
            'product_id' => $product->id,
            'email' => 'buyer@example.com',
        ]);

        $this->post(route('stock-alerts.store', $product), [
            'email' => 'buyer@example.com',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(1, StockAlert::count());
    }

    public function test_variant_must_belong_to_product(): void
    {
        $product = $this->makeProduct();
        $otherProduct = $this->makeProduct(name: 'Other');
        $foreignVariant = ProductVariant::create([
            'product_id' => $otherProduct->id,
            'sku' => 'SKU-'.Str::upper(Str::random(6)),
            'name' => 'D', 'is_default' => true, 'stock' => 0, 'status' => 'active',
        ]);

        $this->post(route('stock-alerts.store', $product), [
            'email' => 'buyer@example.com',
            'variant_id' => $foreignVariant->id,
        ])->assertSessionHasErrors('variant_id');
    }

    public function test_authenticated_user_has_user_id_saved(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct();

        $this->actingAs($user)->post(route('stock-alerts.store', $product), [
            'email' => $user->email,
        ]);

        $this->assertDatabaseHas('stock_alerts', [
            'product_id' => $product->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_json_registration_validates_and_avoids_duplicate_subscriptions(): void
    {
        $url = route('stock-alerts.store', $this->makeProduct());
        $this->postJson($url, ['email' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('email');
        foreach ([1, 2] as $attempt) {
            $this->postJson($url, ['email' => 'test@example.com'])->assertOk()->assertJsonPath('ok', true);
        }
        $this->assertSame(1, StockAlert::where('email', 'test@example.com')->count());
    }

    public function test_subscription_tracks_only_the_selected_sold_out_variant_and_can_be_renewed(): void
    {
        $product = $this->makeProduct();
        $product->update(['product_type' => 'variable']);
        $url = route('stock-alerts.store', $product);
        $empty = $product->variants()->create([
            'sku' => 'EMPTY', 'name' => 'Blue', 'status' => 'active', 'stock' => 0,
        ]);
        $available = $product->variants()->create([
            'sku' => 'AVAILABLE', 'name' => 'Red', 'status' => 'active', 'stock' => 2,
        ]);
        $data = ['email' => 'buyer@example.com'];
        $this->postJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('variant_id');
        $this->postJson($url, $data + ['variant_id' => $available->id])
            ->assertUnprocessable()->assertJsonValidationErrors('variant_id');
        $this->assertDatabaseCount('stock_alerts', 0);

        $data['variant_id'] = $empty->id;
        $this->postJson($url, $data)->assertOk();
        $alert = StockAlert::sole();
        $this->assertEquals($empty->id, $alert->variant_id);
        $alert->update(['notified_at' => now()]);
        $this->postJson($url, $data)->assertOk();
        $this->assertNull($alert->fresh()->notified_at);
        $this->assertDatabaseCount('stock_alerts', 1);
    }

    public function test_default_variant_is_checked_even_when_the_id_is_omitted(): void
    {
        $product = $this->makeProduct();
        $variant = $product->variants()->create([
            'sku' => 'DEFAULT', 'name' => 'Default', 'status' => 'active', 'is_default' => true, 'stock' => 1,
        ]);
        $url = route('stock-alerts.store', $product);
        $data = ['email' => 'buyer@example.com'];
        $this->postJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('variant_id');
        $variant->update(['stock' => 0]);
        $this->postJson($url, $data)->assertOk();
        $this->assertDatabaseHas('stock_alerts', $data + ['variant_id' => $variant->id]);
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
