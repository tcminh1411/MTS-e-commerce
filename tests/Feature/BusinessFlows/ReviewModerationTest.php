<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use CreatesCompletedPurchase, RefreshDatabase;

    private User $sales;

    private Product $phone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
        $this->sales = User::factory()->create();
        $this->sales->assignRole('sales');
        $this->actingAs($this->sales);
        $this->phone = Product::create(['name' => 'AtlasPhone', 'slug' => 'atlas', 'status' => 'active']);
    }

    private function review(int $rating, bool $visible = true, string $at = '2026-01-20 12:00:00'): Review
    {
        $buyer = User::factory()->create();
        $order = $this->purchaseFor($buyer, $this->phone);
        $review = Review::create([
            'user_id' => $buyer->id, 'order_id' => $order->id, 'product_id' => $this->phone->id,
            'rating' => $rating, 'is_visible' => $visible, 'comment' => 'Test review',
        ]);
        $review->created_at = $at;
        $review->save();
        $this->phone->recalculateRating();

        return $review;
    }

    public function test_hidden_filter_includes_end_of_day_and_keeps_global_counts(): void
    {
        $match = $this->review(2, false, '2026-01-20 23:59:59');
        $this->review(2, false, '2026-01-21 00:00:00');
        $this->review(2, false, '2026-01-19 23:59:59');
        $this->review(2);
        $this->review(5, false);
        $this->get(route('admin.reviews.index', [
            'visibility' => 'hidden', 'rating' => '2', 'q' => 'AtlasPhone',
            'date_from' => '2026-01-20', 'date_to' => '2026-01-20',
        ]))->assertOk()->assertViewHas('reviews', fn ($rows) => $rows->total() === 1 && $rows->first()->is($match))
            ->assertViewHas('counts', ['all' => 5, 'visible' => 1, 'hidden' => 4]);
    }

    public function test_search_by_buyer_email_does_not_return_other_reviews_of_same_product(): void
    {
        $match = $this->review(4);
        $this->review(4);
        $this->get(route('admin.reviews.index', ['q' => $match->user->email, 'visibility' => 'visible']))
            ->assertOk()->assertViewHas('reviews', fn ($rows) => $rows->total() === 1 && $rows->first()->is($match));
    }

    public static function invalidFilters(): array
    {
        return [
            [['rating' => '6'], 'rating'],
            [['date_from' => '2026-02-30'], 'date_from'],
            [['date_from' => '2026-01-21', 'date_to' => '2026-01-20'], 'date_to'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filter_is_rejected(array $params, string $field): void
    {
        $this->getJson(route('admin.reviews.index', $params))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_repeated_moderation_preserves_last_effective_actor_and_rating(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $review = $this->review(1);
        $this->review(5);
        $hide = route('admin.reviews.hide', $review);
        $show = route('admin.reviews.show', $review);

        $this->patch($hide)->assertSessionHas('success');
        $this->actingAs($admin)->patch($hide)->assertSessionHas('info');
        $this->assertTrue($review->fresh()->moderator->user->is($this->sales));
        $this->assertTrue($this->sales->adminProfile->moderatedReviews()->sole()->is($review));
        $this->assertSame(1, (int) $this->phone->refresh()->rating_count);
        $this->assertSame(5.0, (float) $this->phone->rating_avg);

        $this->patch($show)->assertSessionHas('success');
        $this->actingAs($this->sales)->patch($show)->assertSessionHas('info');
        $this->assertTrue($review->fresh()->moderator->user->is($admin));
        $this->assertSame(2, (int) $this->phone->refresh()->rating_count);
        $this->assertSame(3.0, (float) $this->phone->rating_avg);
    }

    public function test_deleted_review_is_removed_from_product_rating(): void
    {
        $this->review(4);
        $this->review(1, false);
        $deleted = $this->review(2);
        $this->assertSame(2, $this->phone->fresh()->rating_count);
        $deleted->delete();
        $this->assertSame(1, $this->phone->fresh()->rating_count);
        $this->assertSame('4.00', $this->phone->fresh()->rating_avg);
    }
}
