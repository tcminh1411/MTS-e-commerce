<?php

namespace Tests\Feature\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Database\Seeders\AttributeSeeder;
use Database\Seeders\CouponSeeder;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\DemoProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogFeatureSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_attribute_seeder_can_be_repeated_without_duplicate_values(): void
    {
        $snapshot = static fn () => [
            DB::table('attributes')->orderBy('id')->pluck('slug', 'id')->all(),
            DB::table('attribute_values')->orderBy('id')->get(['id', 'attribute_id', 'slug'])
                ->map(fn ($row) => (array) $row)->all(),
        ];
        $this->seed(AttributeSeeder::class);
        $first = $snapshot();
        $this->assertNotEmpty($first[0]);
        $this->assertNotEmpty($first[1]);
        $this->seed(AttributeSeeder::class);
        $this->assertSame($first, $snapshot());
        $this->assertDatabaseHas('attributes', ['slug' => 'cpu']);
        $this->assertDatabaseHas('attribute_values', ['slug' => 'm3-pro']);
    }

    public function test_demo_product_variants_receive_attributes_and_images(): void
    {
        $this->seedWithLocalImages();
        $iphone = Product::where('slug', 'iphone-18-pro-256gb')->firstOrFail();
        $variant = $iphone->variants()->where('name', 'Đen 256GB')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            ['mau-sac', 'dung-luong', 'ram'],
            $iphone->productAttributes()->where('is_variation', true)->with('attribute')
                ->get()->pluck('attribute.slug')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['Đen', '256GB'], $variant->attributeValues()->pluck('value')->all()
        );
        $images = $iphone->images()->get();
        $this->assertSame(
            ['products/iphone-18-pro-a.webp', 'products/iphone-18-pro-b.webp', 'products/iphone-18-pro-c.webp'],
            $images->map(fn ($image) => $image->getRawOriginal('url'))->all()
        );
        $this->assertSame([true, false, false], $images->pluck('is_primary')->all());
        Http::assertNothingSent();
    }

    public function test_demo_product_seeder_uses_only_matching_local_images(): void
    {
        $this->seedWithLocalImages();
        $images = ProductImage::all();
        $this->assertNotEmpty($images);
        foreach ($images->groupBy('product_id') as $group) {
            $this->assertLessThanOrEqual(3, $group->count());
            $this->assertCount(1, $group->where('is_primary', true));
            $this->assertSame($group->count(), $group->pluck('url')->unique()->count());
            foreach ($group as $image) {
                $this->assertMatchesRegularExpression(
                    '~^products/iphone-18-pro-[abc]\.webp$~', $image->getRawOriginal('url')
                );
            }
        }
        $unmatched = Product::where('slug', 'iphone-air-256gb')->firstOrFail();
        $this->assertFalse($unmatched->images()->exists());
        Http::assertNothingSent();
    }

    private function seedWithLocalImages(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $original = storage_path();
        $temp = sys_get_temp_dir().'/catalog-'.bin2hex(random_bytes(12));
        try {
            $this->app->useStoragePath($temp);
            $dir = storage_path('app/public/products');
            File::ensureDirectoryExists($dir);
            foreach (['d', 'b', 'c', 'a'] as $suffix) {
                File::put($dir.'/iphone-18-pro-'.$suffix.'.webp', 'fixture');
            }
            File::put($dir.'/iphone-18-pro-0.txt', 'ignore');
            $this->seed([AttributeSeeder::class, DemoCatalogSeeder::class, DemoProductSeeder::class]);
        } finally {
            $this->app->useStoragePath($original);
            File::deleteDirectory($temp);
        }
    }

    public function test_coupon_seeder_repeats_targeting_conditions_for_demo_catalog(): void
    {
        $this->seed(DemoCatalogSeeder::class);
        $this->seed(CouponSeeder::class);
        $codes = Coupon::orderBy('id')->pluck('code', 'id')->all();
        $conditions = static fn () => DB::table('coupon_conditions')
            ->orderBy('coupon_id')->orderBy('condition_type')->orderBy('condition_id')
            ->get(['coupon_id', 'condition_type', 'condition_id'])
            ->map(fn ($row) => (array) $row)->all();
        $first = $conditions();
        $this->assertNotEmpty($first);
        $this->seed(CouponSeeder::class);
        $this->assertSame($codes, Coupon::orderBy('id')->pluck('code', 'id')->all());
        $this->assertSame($first, $conditions());

        $saleCouponId = Coupon::query()->where('code', 'SALE20')->value('id');
        $categoryIds = Category::query()
            ->whereIn('slug', ['laptop-gaming', 'laptop-van-phong', 'macbook'])
            ->pluck('id');

        foreach ($categoryIds as $categoryId) {
            $this->assertDatabaseHas('coupon_conditions', [
                'coupon_id' => $saleCouponId,
                'condition_type' => 'category',
                'condition_id' => $categoryId,
            ]);
        }

        $techCouponId = Coupon::query()->where('code', 'TECH50K')->value('id');
        $brandIds = Brand::query()->whereIn('slug', ['apple', 'samsung'])->pluck('id');

        foreach ($brandIds as $brandId) {
            $this->assertDatabaseHas('coupon_conditions', [
                'coupon_id' => $techCouponId,
                'condition_type' => 'brand',
                'condition_id' => $brandId,
            ]);
        }
    }
}
