<?php

namespace Tests\Feature\Admin;

use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\AdminActivityNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    private const MINIMAL_JPEG_BASE64 = '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AKp//2Q==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_new_product_form_defaults_status_to_active(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('value="active" selected', false)
            ->assertDontSee('value="draft" selected', false)
            ->assertSee('data-image-preview-remove', false);
    }

    public function test_admin_creating_simple_product_also_creates_default_variant(): void
    {
        $admin = $this->admin();
        $notificationRecipient = $this->admin();
        Notification::fake();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Simple product',
                'sku' => 'SIMPLE-001',
                'price' => 120000,
                'sale_price' => 110000,
                'cost_price' => 30000.75,
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::where('sku', 'SIMPLE-001')->firstOrFail();
        $variant = $product->variants()->firstOrFail();

        $this->assertSame('simple', $product->product_type);
        $this->assertSame('Mặc định', $variant->name);
        $this->assertSame('SIMPLE-001', $variant->sku);
        $this->assertSame(120000.0, (float) $variant->price);
        $this->assertSame(110000.0, (float) $variant->sale_price);
        $this->assertSame(30000.75, (float) $product->cost_price);
        $this->assertSame(30000.75, (float) $variant->cost_price);
        $this->assertTrue($variant->is_default);

        Notification::assertSentTo(
            $notificationRecipient,
            AdminActivityNotification::class,
            fn (AdminActivityNotification $notification): bool => $notification->title === 'Sản phẩm mới'
                && $notification->message === 'Sản phẩm Simple product vừa được thêm'
                && $notification->url === route('admin.products.index'),
        );
    }

    public function test_updating_simple_product_preserves_its_attribute_less_default_variant_and_stock(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $product->update(['product_type' => 'simple']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $product->sku,
            'name' => 'Mặc định',
            'price' => 100000,
            'is_default' => true,
            'stock' => 7,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => 110000,
                'status' => 'active',
                'variants' => [
                    [
                        'id' => $variant->id,
                        'name' => 'Mặc định',
                        'sku' => $variant->sku,
                        'price' => 110000,
                        'cost_price' => 12500.75,
                        'status' => 'active',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $variant->refresh();
        $this->assertModelExists($variant);
        $this->assertSame(7, $variant->stock);
        $this->assertTrue($variant->is_default);
        $this->assertSame(12500.75, (float) $variant->cost_price);
        $this->assertSame('simple', $product->fresh()->product_type);
    }

    public function test_admin_saves_cost_price_for_new_product_variants(): void
    {
        $admin = $this->admin();
        $attribute = Attribute::create([
            'name' => 'Color',
            'slug' => 'color',
            'type' => 'select',
        ]);
        $value = $attribute->values()->create(['value' => 'Blue', 'slug' => 'blue']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Product with variant cost',
                'sku' => 'VARIANT-COST-PRODUCT',
                'price' => 120000,
                'cost_price' => 30000.25,
                'status' => 'active',
                'attribute_ids' => [$attribute->id],
                'variation_attribute_ids' => [$attribute->id],
                'variants' => [
                    [
                        'sku' => 'VARIANT-COST-BLUE',
                        'name' => 'Blue',
                        'price' => 120000,
                        'cost_price' => 35000.75,
                        'status' => 'active',
                        'attribute_value_ids' => [$value->id],
                    ],
                ],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $variant = ProductVariant::where('sku', 'VARIANT-COST-BLUE')->firstOrFail();
        $this->assertSame(35000.75, (float) $variant->cost_price);
    }

    public function test_admin_rejects_fractional_prices_for_products_and_variants(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Fractional prices product',
                'sku' => 'FRACTIONAL-PRICES',
                'price' => 120000.5,
                'sale_price' => 110000.25,
                'cost_price' => 35000.75,
                'status' => 'active',
                'variants' => [
                    [
                        'sku' => 'FRACTIONAL-PRICES-VARIANT',
                        'name' => 'Default',
                        'price' => 120000.5,
                        'sale_price' => 110000.25,
                        'cost_price' => 35000.75,
                        'status' => 'active',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'price',
                'sale_price',
                'variants.0.price',
                'variants.0.sale_price',
            ]);

        $this->assertDatabaseMissing('products', ['sku' => 'FRACTIONAL-PRICES']);
    }

    public function test_admin_variant_endpoint_rejects_fractional_prices(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Fractional variant',
                'sku' => 'FRACTIONAL-VARIANT',
                'price' => 120000.5,
                'sale_price' => 110000.25,
                'status' => 'active',
            ])
            ->assertSessionHasErrors(['price', 'sale_price']);

        $this->assertDatabaseMissing('product_variants', ['sku' => 'FRACTIONAL-VARIANT']);
    }

    public function test_product_edit_form_displays_selling_prices_as_whole_dong(): void
    {
        $admin = $this->admin();
        $product = Product::create([
            'name' => 'Whole dong prices',
            'sku' => 'WHOLE-DONG-PRICES',
            'slug' => 'whole-dong-prices',
            'price' => 120000,
            'sale_price' => 110000,
            'cost_price' => 35000.75,
            'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'WHOLE-DONG-PRICES-VARIANT',
            'name' => 'Default',
            'price' => 120000,
            'sale_price' => 110000,
            'cost_price' => 35000.75,
            'is_default' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('value="120000"', false)
            ->assertSee('value="110000"', false)
            ->assertViewHas('existingVariants', fn (array $variants): bool => $variants[0]['id'] === $variant->id
                && $variants[0]['price'] === 120000
                && $variants[0]['sale_price'] === 110000
                && $variants[0]['cost_price'] === '35000.75');
    }

    public function test_admin_cannot_save_a_negative_variant_cost_price(): void
    {
        $admin = $this->admin();
        $attribute = Attribute::create([
            'name' => 'Color',
            'slug' => 'negative-cost-color',
            'type' => 'select',
        ]);
        $value = $attribute->values()->create(['value' => 'Blue', 'slug' => 'negative-cost-blue']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Product with invalid variant cost',
                'sku' => 'INVALID-VARIANT-COST',
                'price' => 120000,
                'status' => 'active',
                'attribute_ids' => [$attribute->id],
                'variation_attribute_ids' => [$attribute->id],
                'variants' => [
                    [
                        'sku' => 'INVALID-VARIANT-COST-BLUE',
                        'name' => 'Blue',
                        'price' => 120000,
                        'cost_price' => -1,
                        'status' => 'active',
                        'attribute_value_ids' => [$value->id],
                    ],
                ],
            ])
            ->assertSessionHasErrors('variants.0.cost_price');

        $this->assertDatabaseMissing('products', ['sku' => 'INVALID-VARIANT-COST']);
    }

    public function test_admin_can_assign_attributes_to_a_product(): void
    {
        $admin = $this->admin();
        $attribute = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'mau-sac',
            'type' => 'color',
        ]);

        $value = $attribute->values()->create(['value' => 'Blue', 'slug' => 'blue']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Product with attributes',
                'sku' => 'ATTR-PRODUCT',
                'price' => 120000,
                'status' => 'active',
                'attribute_ids' => [$attribute->id],
                'variation_attribute_ids' => [$attribute->id],
                'variants' => [[
                    'sku' => 'ATTR-BLUE', 'name' => 'Blue', 'price' => 120000,
                    'attribute_value_ids' => [$value->id],
                ]],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::where('sku', 'ATTR-PRODUCT')->firstOrFail();
        $variant = $product->variants()->where('sku', 'ATTR-BLUE')->sole();
        $this->assertTrue($variant->attributeValues()->whereKey($value->id)->exists());
        $this->assertDatabaseHas('product_attributes', [
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);
        $this->assertSame('variable', $product->product_type);
    }

    public function test_edit_product_form_displays_assigned_attribute_values_for_variant_forms(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $attribute = Attribute::create([
            'name' => 'Color',
            'slug' => 'color',
            'type' => 'select',
        ]);
        $value = $attribute->values()->create(['value' => 'Blue', 'slug' => 'blue']);
        $product->productAttributes()->create([
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'FORM-ATTRIBUTE-VARIANT',
            'name' => 'Blue',
            'price' => 100000,
            'is_default' => true,
            'status' => 'active',
        ]);
        $variant->attributeValues()->sync([$value->id]);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('name="attribute_ids[]"', false)
            ->assertSee('name="variation_attribute_ids[]"', false)
            ->assertSee('data-existing-variants=', false)
            ->assertSee('[attribute_value_ids][]', false)
            ->assertViewHas('assignedAttributeSettings', fn ($settings) =>
                ($settings[$attribute->id]['is_variation'] ?? false) === true
            )
            ->assertViewHas('existingVariants', fn ($rows) =>
                collect($rows)->firstWhere('id', $variant->id)['attribute_value_ids'] === [$value->id]
            )
            ->assertSee('Blue');
    }

    public function test_edit_product_form_preselects_the_color_linked_to_an_image_and_primary_choice(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $product->update(['product_type' => 'variable']);
        $attribute = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'mapped-image-form-color',
            'type' => 'color',
        ]);
        $red = $attribute->values()->create(['value' => 'Red', 'slug' => 'mapped-image-form-red']);
        $product->productAttributes()->create([
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'MAPPED-IMAGE-FORM-RED',
            'name' => 'Red',
            'price' => 100000,
            'is_default' => true,
            'status' => 'active',
        ]);
        $variant->attributeValues()->sync([$red->id]);
        ProductImage::create([
            'product_id' => $product->id,
            'attribute_value_id' => $red->id,
            'url' => 'products/mapped-image-form.jpg',
            'is_primary' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk();
        $response
            ->assertSee('name="existing_image_attribute_value_ids['.$product->images->first()->id.']"', false)
            ->assertSee('data-image-primary', false)
            ->assertSee('validateImageColorMappings($event)', false);
        $this->assertMatchesRegularExpression(
            '/<option value="'.$red->id.'"\\s+selected>/',
            $response->getContent(),
        );
        $this->assertMatchesRegularExpression(
            '/name="primary_image" value="existing:'.$product->images->first()->id.'"[^>]*checked/',
            $response->getContent(),
        );
    }

    public function test_product_cannot_unassign_an_attribute_used_by_a_variant(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $attribute = Attribute::create([
            'name' => 'Size',
            'slug' => 'size',
            'type' => 'select',
        ]);
        $value = $attribute->values()->create(['value' => 'M', 'slug' => 'm']);
        $product->productAttributes()->create([
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'USED-ATTRIBUTE',
            'name' => 'M',
            'price' => 100000,
            'is_default' => true,
            'status' => 'active',
        ]);
        $variant->attributeValues()->sync([$value->id]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Changed product name',
                'sku' => $product->sku,
                'price' => 100000,
                'status' => 'active',
                'variants' => [[
                    'id' => $variant->id, 'sku' => $variant->sku, 'name' => $variant->name,
                    'price' => (int) $variant->price, 'attribute_value_ids' => [$value->id],
                ]],
            ])
            ->assertSessionHasErrors([
                'attribute_ids' => 'Không thể bỏ thuộc tính đang được dùng bởi biến thể.',
            ]);

        $this->assertSame($product->name, $product->fresh()->name);
        $this->assertDatabaseHas('product_attributes', [
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
        ]);
        $this->assertDatabaseHas('variant_attribute_values', [
            'variant_id' => $variant->id,
            'attribute_value_id' => $value->id,
        ]);
    }

    public function test_admin_can_create_product_with_same_name_after_soft_deleting_previous_product(): void
    {
        $admin = $this->admin();
        $deletedProduct = Product::create([
            'name' => 'Same name',
            'sku' => 'OLD-SKU',
            'slug' => 'same-name',
            'price' => 100000,
            'status' => 'active',
        ]);
        $deletedProduct->delete();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Same name',
                'slug' => '',
                'sku' => 'NEW-SKU',
                'price' => 100000,
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', [
            'name' => 'Same name',
            'sku' => 'NEW-SKU',
            'slug' => 'same-name-1',
            'deleted_at' => null,
        ]);
    }

    public function test_admin_cannot_reuse_slug_from_soft_deleted_product(): void
    {
        $admin = $this->admin();
        $deletedProduct = Product::create([
            'name' => 'Archived product',
            'sku' => 'ARCHIVED-SKU',
            'slug' => 'reserved-slug',
            'price' => 100000,
            'status' => 'active',
        ]);
        $deletedProduct->delete();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'New product',
                'slug' => 'reserved-slug',
                'sku' => 'NEW-SLUG-SKU',
                'price' => 100000,
                'status' => 'active',
            ])
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseMissing('products', [
            'sku' => 'NEW-SLUG-SKU',
        ]);
    }

    public function test_backfill_command_creates_default_variant_for_simple_product_without_variants(): void
    {
        $product = Product::create([
            'name' => 'Legacy simple product',
            'sku' => 'LEGACY-SIMPLE',
            'slug' => 'legacy-simple-product',
            'product_type' => 'simple',
            'price' => 90000,
            'status' => 'active',
        ]);

        $this->artisan('products:ensure-simple-variants')
            ->assertSuccessful();

        $variant = $product->variants()->firstOrFail();
        $this->assertSame('Mặc định', $variant->name);
        $this->assertTrue($variant->is_default);
        $this->assertSame(90000.0, (float) $variant->price);
    }

    public function test_backfill_command_repairs_variable_product_without_variation_attributes(): void
    {
        $product = Product::create([
            'name' => 'Legacy product without options',
            'sku' => 'LEGACY-NO-OPTIONS',
            'slug' => 'legacy-product-without-options',
            'product_type' => 'variable',
            'price' => 90000,
            'status' => 'active',
        ]);

        $this->artisan('products:ensure-simple-variants')
            ->assertSuccessful();

        $variant = $product->variants()->where('is_default', true)->firstOrFail();
        $this->assertSame('simple', $product->fresh()->product_type);
        $this->assertSame('Mặc định', $variant->name);
        $this->assertSame(90000.0, (float) $variant->price);
    }

    public function test_backfill_command_marks_existing_attribute_less_variant_as_default(): void
    {
        $product = Product::create([
            'name' => 'Legacy product with one optionless variant',
            'sku' => 'LEGACY-OPTIONLESS-VARIANT',
            'slug' => 'legacy-product-with-optionless-variant',
            'product_type' => 'variable',
            'price' => 90000,
            'status' => 'active',
        ]);
        $variant = $product->variants()->create([
            'sku' => 'LEGACY-OPTIONLESS-SKU',
            'name' => 'Base',
            'price' => 90000,
            'is_default' => false,
            'status' => 'active',
        ]);

        $this->artisan('products:ensure-simple-variants')
            ->assertSuccessful();

        $variant->refresh();
        $this->assertSame('simple', $product->fresh()->product_type);
        $this->assertTrue($variant->is_default);
        $this->assertSame(1, $product->variants()->count());
    }

    public function test_adding_variant_changes_product_type_to_variable(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'IMAGE-DEFAULT',
            'name' => 'Default',
            'price' => 100000,
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Red',
                'sku' => 'IMAGE-RED',
                'price' => 120000,
                'status' => 'active',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('variable', $product->fresh()->product_type);
        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'sku' => 'IMAGE-RED',
            'name' => 'Red',
        ]);
    }

    public function test_first_variant_created_without_attributes_is_default(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $product->variants()->delete();

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Mặc định',
                'sku' => 'ATTRIBUTE-LESS-DEFAULT',
                'price' => 120000,
                'status' => 'active',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $variant = $product->variants()->where('sku', 'ATTRIBUTE-LESS-DEFAULT')->firstOrFail();
        $this->assertTrue($variant->is_default);
        $this->assertCount(0, $variant->attributeValues);
    }

    public function test_admin_can_create_variant_and_auto_generate_its_name_from_selected_attributes(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $attribute = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'mau-sac',
            'type' => 'color',
        ]);
        $value = $attribute->values()->create([
            'value' => 'Đỏ',
            'slug' => 'do',
            'color_code' => '#ff0000',
        ]);
        $product->productAttributes()->create([
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => '',
                'sku' => 'ATTR-VARIANT',
                'price' => 120000,
                'status' => 'active',
                'attribute_values' => [$value->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $variant = ProductVariant::where('sku', 'ATTR-VARIANT')->firstOrFail();
        $this->assertSame('Đỏ', $variant->name);
        $this->assertDatabaseHas('variant_attribute_values', [
            'variant_id' => $variant->id,
            'attribute_value_id' => $value->id,
        ]);
    }

    public function test_admin_can_assign_attributes_and_create_variant_without_saving_product_first(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $attribute = Attribute::create([
            'name' => 'Color',
            'slug' => 'color',
            'type' => 'select',
        ]);
        $value = $attribute->values()->create(['value' => 'Blue', 'slug' => 'blue']);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'attribute_ids' => [$attribute->id],
                'variation_attribute_ids' => [$attribute->id],
                'attribute_values' => [$value->id],
                'name' => '',
                'sku' => 'UNSAVED-ATTRIBUTE-VARIANT',
                'price' => 120000,
                'status' => 'active',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $variant = ProductVariant::query()->where('sku', 'UNSAVED-ATTRIBUTE-VARIANT')->firstOrFail();

        $this->assertDatabaseHas('product_attributes', [
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);
        $this->assertSame('Blue', $variant->name);
        $this->assertDatabaseHas('variant_attribute_values', [
            'variant_id' => $variant->id,
            'attribute_value_id' => $value->id,
        ]);
    }

    public function test_invalid_variant_does_not_save_unsaved_product_attributes(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $attribute = Attribute::create([
            'name' => 'Color',
            'slug' => 'color',
            'type' => 'select',
        ]);
        $value = $attribute->values()->create(['value' => 'Blue', 'slug' => 'blue']);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'attribute_ids' => [$attribute->id],
                'variation_attribute_ids' => [$attribute->id],
                'attribute_values' => [$value->id],
                'name' => '',
                'sku' => 'INVALID-UNSAVED-ATTRIBUTE-VARIANT',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('price');

        $this->assertDatabaseMissing('product_attributes', [
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
        ]);
        $this->assertDatabaseMissing('product_variants', [
            'product_id' => $product->id,
            'sku' => 'INVALID-UNSAVED-ATTRIBUTE-VARIANT',
        ]);
    }

    public function test_admin_can_update_variant_attribute_values_and_generated_name(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $attribute = Attribute::create([
            'name' => 'Color',
            'slug' => 'color',
            'type' => 'select',
        ]);
        $red = $attribute->values()->create(['value' => 'Red', 'slug' => 'red']);
        $blue = $attribute->values()->create(['value' => 'Blue', 'slug' => 'blue']);
        $product->productAttributes()->create([
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'EDIT-ATTRIBUTE-VARIANT',
            'name' => 'Red',
            'price' => 100000,
            'is_default' => true,
            'status' => 'active',
        ]);
        $variant->attributeValues()->sync([$red->id]);

        $this->actingAs($admin)
            ->put(route('admin.products.variants.update', [$product, $variant]), [
                'name' => 'Red',
                'auto_name' => '1',
                'sku' => 'EDIT-ATTRIBUTE-VARIANT',
                'price' => 110000,
                'status' => 'active',
                'attribute_values' => [$blue->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Blue', $variant->fresh()->name);
        $this->assertDatabaseMissing('variant_attribute_values', [
            'variant_id' => $variant->id,
            'attribute_value_id' => $red->id,
        ]);
        $this->assertDatabaseHas('variant_attribute_values', [
            'variant_id' => $variant->id,
            'attribute_value_id' => $blue->id,
        ]);
    }

    public function test_variant_cannot_use_an_attribute_value_not_assigned_to_its_product(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $attribute = Attribute::create([
            'name' => 'Size',
            'slug' => 'size',
            'type' => 'select',
        ]);
        $value = $attribute->values()->create(['value' => 'M', 'slug' => 'm']);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'M',
                'sku' => 'UNASSIGNED-VALUE',
                'price' => 120000,
                'status' => 'active',
                'attribute_values' => [$value->id],
            ])
            ->assertSessionHasErrors([
                'attribute_values' => 'Giá trị phải thuộc thuộc tính biến thể đã gán cho sản phẩm.',
            ]);

        $this->assertDatabaseMissing('product_variants', ['sku' => 'UNASSIGNED-VALUE']);
    }

    public function test_variant_requires_one_value_for_each_variation_attribute(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $color = Attribute::create([
            'name' => 'Color',
            'slug' => 'color',
            'type' => 'select',
        ]);
        $size = Attribute::create([
            'name' => 'Size',
            'slug' => 'size',
            'type' => 'select',
        ]);
        $red = $color->values()->create(['value' => 'Red', 'slug' => 'red']);
        $size->values()->create(['value' => 'M', 'slug' => 'm']);
        $product->productAttributes()->createMany([
            ['attribute_id' => $color->id, 'is_variation' => true],
            ['attribute_id' => $size->id, 'is_variation' => true],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Red',
                'sku' => 'INCOMPLETE-VARIANT',
                'price' => 120000,
                'status' => 'active',
                'attribute_values' => [$red->id],
            ])
            ->assertSessionHasErrors([
                'attribute_values' => 'Hãy chọn đúng một giá trị cho mỗi thuộc tính biến thể.',
            ]);

        $this->assertDatabaseMissing('product_variants', ['sku' => 'INCOMPLETE-VARIANT']);
    }

    public function test_admin_can_create_variant_with_uploaded_image(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $product = $this->makeProduct();

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Red',
                'sku' => 'IMAGE-RED',
                'price' => 120000,
                'status' => 'active',
                'image_file' => UploadedFile::fake()->image('variant.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $variant = ProductVariant::where('sku', 'IMAGE-RED')->firstOrFail();

        $this->assertStringStartsWith('variants/', $variant->image_url);
        Storage::disk('public')->assertExists($variant->image_url);
    }

    public function test_admin_can_link_uploaded_jpg_images_to_colors_and_choose_the_primary_image(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $notificationRecipient = $this->admin();
        Notification::fake();
        $attribute = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'image-color',
            'type' => 'color',
        ]);
        $red = $attribute->values()->create(['value' => 'Red', 'slug' => 'image-red']);
        $blue = $attribute->values()->create(['value' => 'Blue', 'slug' => 'image-blue']);
        $size = Attribute::create([
            'name' => 'Size',
            'slug' => 'image-size',
            'type' => 'select',
        ]);
        $small = $size->values()->create(['value' => 'Small', 'slug' => 'image-small']);
        $large = $size->values()->create(['value' => 'Large', 'slug' => 'image-large']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Mapped image product',
                'sku' => 'MAPPED-IMAGE-PRODUCT',
                'price' => 120000,
                'status' => 'active',
                'attribute_ids' => [$attribute->id, $size->id],
                'variation_attribute_ids' => [$attribute->id, $size->id],
                'variants' => [
                    [
                        'sku' => 'MAPPED-IMAGE-RED-SMALL',
                        'name' => 'Red / Small',
                        'price' => 120000,
                        'status' => 'active',
                        'attribute_value_ids' => [$red->id, $small->id],
                    ],
                    [
                        'sku' => 'MAPPED-IMAGE-RED-LARGE',
                        'price' => 120000,
                        'status' => 'active',
                        'attribute_value_ids' => [$red->id, $large->id],
                    ],
                    [
                        'sku' => 'MAPPED-IMAGE-BLUE-SMALL',
                        'name' => 'Blue / Small',
                        'price' => 120000,
                        'status' => 'active',
                        'attribute_value_ids' => [$blue->id, $small->id],
                    ],
                ],
                'images' => [
                    $this->fakeJpegImage('red.jpg'),
                    $this->fakeJpegImage('blue.jpg'),
                ],
                'new_image_attribute_value_ids' => [$red->id, $blue->id],
                'primary_image' => 'new:1',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::where('sku', 'MAPPED-IMAGE-PRODUCT')->firstOrFail();
        $images = $product->images()->orderBy('sort_order')->get();

        $this->assertDatabaseHas('product_images', [
            'id' => $images[0]->id,
            'product_id' => $product->id,
            'variant_id' => null,
            'attribute_value_id' => $red->id,
            'is_primary' => false,
        ]);
        $this->assertDatabaseHas('product_images', [
            'id' => $images[1]->id,
            'product_id' => $product->id,
            'variant_id' => null,
            'attribute_value_id' => $blue->id,
            'is_primary' => true,
        ]);
        Storage::disk('public')->assertExists($images[0]->getRawOriginal('url'));
        Storage::disk('public')->assertExists($images[1]->getRawOriginal('url'));
        $this->assertSame('jpg', pathinfo($images[0]->getRawOriginal('url'), PATHINFO_EXTENSION));
        Notification::assertSentTo(
            $notificationRecipient,
            AdminActivityNotification::class,
            fn (AdminActivityNotification $notification): bool => $notification->title === 'Sản phẩm mới'
                && $notification->message === 'Sản phẩm Mapped image product vừa được thêm',
        );
    }

    public function test_admin_cannot_link_uploaded_product_image_to_a_color_not_used_by_a_variant(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $attribute = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'selected-image-color',
            'type' => 'color',
        ]);
        $red = $attribute->values()->create(['value' => 'Red', 'slug' => 'selected-image-red']);
        $blue = $attribute->values()->create(['value' => 'Blue', 'slug' => 'selected-image-blue']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Image with unselected attribute',
                'sku' => 'IMAGE-UNSELECTED-ATTRIBUTE',
                'price' => 120000,
                'status' => 'active',
                'attribute_ids' => [$attribute->id],
                'variation_attribute_ids' => [$attribute->id],
                'variants' => [
                    [
                        'sku' => 'IMAGE-UNSELECTED-ATTRIBUTE-RED',
                        'name' => 'Red',
                        'price' => 120000,
                        'status' => 'active',
                        'attribute_value_ids' => [$red->id],
                    ],
                ],
                'images' => [$this->fakeJpegImage('small.jpg')],
                'new_image_attribute_value_ids' => [$blue->id],
            ])
            ->assertSessionHasErrors([
                'new_image_attribute_value_ids.0' => 'Chỉ có thể chọn màu đang dùng trong biến thể của sản phẩm.',
            ]);

        $this->assertDatabaseMissing('products', ['sku' => 'IMAGE-UNSELECTED-ATTRIBUTE']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_admin_cannot_link_uploaded_product_image_to_a_non_color_attribute_value(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $color = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'unselected-image-value-color',
            'type' => 'color',
        ]);
        $red = $color->values()->create(['value' => 'Red', 'slug' => 'unselected-image-value-red']);
        $size = Attribute::create([
            'name' => 'Size',
            'slug' => 'unselected-image-value-size',
            'type' => 'select',
        ]);
        $small = $size->values()->create(['value' => 'Small', 'slug' => 'unselected-image-value-small']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Image with unselected variant value',
                'sku' => 'IMAGE-UNSELECTED-VALUE',
                'price' => 120000,
                'status' => 'active',
                'attribute_ids' => [$color->id, $size->id],
                'variation_attribute_ids' => [$color->id, $size->id],
                'variants' => [
                    [
                        'sku' => 'IMAGE-UNSELECTED-VALUE-RED',
                        'name' => 'Red',
                        'price' => 120000,
                        'status' => 'active',
                        'attribute_value_ids' => [$red->id, $small->id],
                    ],
                ],
                'images' => [$this->fakeJpegImage('small.jpg')],
                'new_image_attribute_value_ids' => [$small->id],
            ])
            ->assertSessionHasErrors([
                'new_image_attribute_value_ids.0' => 'Chỉ có thể chọn màu đang dùng trong biến thể của sản phẩm.',
            ]);

        $this->assertDatabaseMissing('products', ['sku' => 'IMAGE-UNSELECTED-VALUE']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_admin_can_change_the_color_linked_to_an_existing_product_image(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $product->update(['product_type' => 'variable']);
        $attribute = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'existing-image-color',
            'type' => 'color',
        ]);
        $red = $attribute->values()->create(['value' => 'Red', 'slug' => 'existing-image-red']);
        $blue = $attribute->values()->create(['value' => 'Blue', 'slug' => 'existing-image-blue']);
        $product->productAttributes()->create([
            'attribute_id' => $attribute->id,
            'is_variation' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'EXISTING-IMAGE-RED',
            'name' => 'Red',
            'price' => 100000,
            'is_default' => true,
            'status' => 'active',
        ]);
        $variant->attributeValues()->sync([$red->id]);
        $blueVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'EXISTING-IMAGE-BLUE',
            'name' => 'Blue',
            'price' => 100000,
            'status' => 'active',
        ]);
        $blueVariant->attributeValues()->sync([$blue->id]);
        $image = ProductImage::create([
            'product_id' => $product->id,
            'attribute_value_id' => $red->id,
            'url' => 'products/existing.jpg',
            'is_primary' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => 100000,
                'status' => 'active',
                'attribute_ids' => [$attribute->id],
                'variation_attribute_ids' => [$attribute->id],
                'variants' => [
                    [
                        'id' => $variant->id,
                        'sku' => $variant->sku,
                        'name' => 'Red',
                        'price' => 100000,
                        'status' => 'active',
                        'attribute_value_ids' => [$red->id],
                    ],
                    [
                        'id' => $blueVariant->id,
                        'sku' => $blueVariant->sku,
                        'name' => 'Blue',
                        'price' => 100000,
                        'status' => 'active',
                        'attribute_value_ids' => [$blue->id],
                    ],
                ],
                'existing_image_attribute_value_ids' => [$image->id => $blue->id],
                'primary_image' => 'existing:'.$image->id,
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_images', [
            'id' => $image->id,
            'variant_id' => null,
            'attribute_value_id' => $blue->id,
            'is_primary' => true,
        ]);
    }

    public function test_admin_rejects_multiple_images_linked_to_the_same_color(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $color = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'mixed-image-color',
            'type' => 'color',
        ]);
        $red = $color->values()->create(['value' => 'Red', 'slug' => 'mixed-image-red']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Duplicate color image mapping',
                'sku' => 'DUPLICATE-COLOR-IMAGE-MAPPING',
                'price' => 120000,
                'status' => 'active',
                'attribute_ids' => [$color->id],
                'variation_attribute_ids' => [$color->id],
                'variants' => [
                    [
                        'sku' => 'DUPLICATE-COLOR-RED',
                        'name' => 'Red',
                        'price' => 120000,
                        'status' => 'active',
                        'attribute_value_ids' => [$red->id],
                    ],
                ],
                'images' => [
                    $this->fakeJpegImage('red.jpg'),
                    $this->fakeJpegImage('another-red.jpg'),
                ],
                'new_image_attribute_value_ids' => [$red->id, $red->id],
            ])
            ->assertSessionHasErrors([
                'new_image_attribute_value_ids.1' => 'Mỗi màu chỉ được liên kết với một ảnh.',
            ]);

        $this->assertDatabaseMissing('products', ['sku' => 'DUPLICATE-COLOR-IMAGE-MAPPING']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_admin_rejects_an_invalid_primary_image_before_storing_uploads(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Invalid primary image selection',
                'sku' => 'INVALID-PRIMARY-IMAGE',
                'price' => 120000,
                'status' => 'active',
                'images' => [$this->fakeJpegImage('photo.jpg')],
                'primary_image' => 'new:4',
            ])
            ->assertSessionHasErrors([
                'primary_image' => 'Chọn một ảnh hiện có hoặc ảnh vừa tải lên làm ảnh chính.',
            ]);

        $this->assertDatabaseMissing('products', ['sku' => 'INVALID-PRIMARY-IMAGE']);
        Storage::disk('public')->assertEmpty();
    }

    public function test_admin_keeps_uploaded_product_images_shared_when_no_color_is_selected(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        Notification::fake();
        $color = Attribute::create([
            'name' => 'Color',
            'slug' => 'image-attribute-mismatch-color',
            'type' => 'select',
        ]);
        $red = $color->values()->create(['value' => 'Red', 'slug' => 'image-attribute-mismatch-red']);
        $size = Attribute::create([
            'name' => 'Size',
            'slug' => 'image-attribute-mismatch-size',
            'type' => 'select',
        ]);
        $small = $size->values()->create(['value' => 'Small', 'slug' => 'image-attribute-mismatch-small']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Shared image product',
                'sku' => 'SHARED-IMAGE-PRODUCT',
                'price' => 120000,
                'status' => 'active',
                'attribute_ids' => [$color->id, $size->id],
                'variation_attribute_ids' => [$color->id, $size->id],
                'variants' => [
                    [
                        'sku' => 'IMAGE-ATTRIBUTE-MISMATCH-RED-SMALL',
                        'name' => 'Red / Small',
                        'price' => 120000,
                        'status' => 'active',
                        'attribute_value_ids' => [$red->id, $small->id],
                    ],
                ],
                'images' => [$this->fakeJpegImage('red.jpg')],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $product = Product::where('sku', 'SHARED-IMAGE-PRODUCT')->firstOrFail();
        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'variant_id' => null,
            'attribute_value_id' => null,
            'is_primary' => true,
        ]);
        Storage::disk('public')->assertCount('products/'.$product->id, 1);
    }

    public function test_admin_cannot_assign_an_image_owned_by_another_product(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $otherProduct = Product::create([
            'name' => 'Other image product',
            'sku' => 'OTHER-IMAGE-PRODUCT',
            'slug' => 'other-image-product',
            'price' => 100000,
            'status' => 'active',
        ]);
        $foreignImage = ProductImage::create([
            'product_id' => $otherProduct->id,
            'url' => 'products/other/red.jpg',
        ]);
        $color = Attribute::create([
            'name' => 'Màu sắc',
            'slug' => 'foreign-image-color',
            'type' => 'color',
        ]);
        $red = $color->values()->create(['value' => 'Red', 'slug' => 'foreign-image-red']);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => 100000,
                'status' => 'active',
                'existing_image_attribute_value_ids' => [$foreignImage->id => $red->id],
            ])
            ->assertSessionHasErrors([
                'images' => 'Ảnh được chọn không thuộc sản phẩm này.',
            ]);

        $this->assertDatabaseHas('product_images', [
            'id' => $foreignImage->id,
            'product_id' => $otherProduct->id,
            'variant_id' => null,
            'attribute_value_id' => null,
        ]);
    }

    public function test_admin_can_create_variant_with_external_image_url(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Red',
                'sku' => 'URL-RED',
                'price' => 120000,
                'status' => 'active',
                'image_url' => 'https://example.com/red.jpg',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_variants', [
            'sku' => 'URL-RED',
            'image_url' => 'https://example.com/red.jpg',
        ]);
    }

    public function test_admin_can_update_variant_details_and_make_it_the_default(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $defaultVariant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'EDIT-DEFAULT',
            'name' => 'Mặc định',
            'price' => 100000,
            'is_default' => true,
            'stock' => 4,
            'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'EDIT-OLD',
            'name' => 'Đỏ',
            'price' => 120000,
            'is_default' => false,
            'stock' => 7,
            'status' => 'inactive',
        ]);

        $editResponse = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk();
        $editResponse->assertSee('Lưu sản phẩm')
            ->assertViewHas('existingVariants', fn ($rows) =>
                collect($rows)->firstWhere('id', $variant->id)['sku'] === 'EDIT-OLD'
            );

        $this->actingAs($admin)
            ->put(route('admin.products.variants.update', [$product, $variant]), [
                'name' => 'Đỏ / L',
                'sku' => 'EDIT-NEW',
                'price' => 150000,
                'sale_price' => 140000,
                'is_default' => '1',
                'status' => 'active',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $variant->refresh();
        $defaultVariant->refresh();

        $this->assertSame('Đỏ / L', $variant->name);
        $this->assertSame('EDIT-NEW', $variant->sku);
        $this->assertSame(150000.0, (float) $variant->price);
        $this->assertSame(140000.0, (float) $variant->sale_price);
        $this->assertTrue($variant->is_default);
        $this->assertFalse($defaultVariant->is_default);
        $this->assertSame(7, $variant->stock);
    }

    public function test_admin_can_replace_variant_image_and_old_local_file_is_deleted(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('variants/old.jpg', 'old image');
        $admin = $this->admin();
        $product = $this->makeProduct();
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'IMAGE-REPLACE',
            'name' => 'Blue',
            'price' => 120000,
            'image_url' => 'variants/old.jpg',
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.variants.update', [$product, $variant]), [
                'name' => 'Blue',
                'sku' => 'IMAGE-REPLACE',
                'price' => 120000,
                'status' => 'active',
                'image_file' => UploadedFile::fake()->image('new.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $variant->refresh();
        $this->assertStringStartsWith('variants/', $variant->image_url);
        $this->assertNotSame('variants/old.jpg', $variant->image_url);
        Storage::disk('public')->assertExists($variant->image_url);
        Storage::disk('public')->assertMissing('variants/old.jpg');
    }

    public function test_admin_can_replace_local_variant_image_with_external_url(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('variants/old.jpg', 'old image');
        $admin = $this->admin();
        $product = $this->makeProduct();
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'IMAGE-URL',
            'name' => 'Blue',
            'price' => 120000,
            'image_url' => 'variants/old.jpg',
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.variants.update', [$product, $variant]), [
                'name' => 'Blue',
                'sku' => 'IMAGE-URL',
                'price' => 120000,
                'status' => 'active',
                'image_url' => 'https://example.com/blue.jpg',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('https://example.com/blue.jpg', $variant->fresh()->image_url);
        Storage::disk('public')->assertMissing('variants/old.jpg');
    }

    public function test_updating_variant_without_new_image_keeps_current_image(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'IMAGE-KEEP',
            'name' => 'Blue',
            'price' => 120000,
            'image_url' => 'https://example.com/blue.jpg',
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.variants.update', [$product, $variant]), [
                'name' => 'Blue updated',
                'sku' => 'IMAGE-KEEP',
                'price' => 125000,
                'status' => 'active',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('https://example.com/blue.jpg', $variant->fresh()->image_url);
    }

    public function test_variant_image_fields_are_not_displayed_on_the_product_edit_form(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'IMAGE-FORM',
            'name' => 'Blue',
            'price' => 120000,
            'image_url' => 'https://example.com/blue.jpg',
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="images[]"', false)
            ->assertDontSee('Ảnh theo biến thể')
            ->assertDontSee('Tải ảnh riêng cho từng biến thể')
            ->assertDontSee('name="image_file"', false)
            ->assertDontSee(route('admin.products.variants.update', [$product, $variant]));
    }

    public function test_variant_image_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $product = $this->makeProduct();

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Invalid',
                'sku' => 'IMAGE-INVALID',
                'price' => 120000,
                'status' => 'active',
                'image_file' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'image_file' => 'File biến thể phải là ảnh.',
            ]);

        $this->assertDatabaseMissing('product_variants', ['sku' => 'IMAGE-INVALID']);
        $this->assertSame([], Storage::disk('public')->allFiles('variants'));
    }

    public function test_variant_image_url_rejects_non_http_protocols(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();

        $this->actingAs($admin)
            ->post(route('admin.products.variants.store', $product), [
                'name' => 'Invalid URL',
                'sku' => 'IMAGE-INVALID-URL',
                'price' => 120000,
                'status' => 'active',
                'image_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors([
                'image_url' => 'URL ảnh phải bắt đầu bằng http hoặc https.',
            ]);

        $this->assertDatabaseMissing('product_variants', ['sku' => 'IMAGE-INVALID-URL']);
    }

    public function test_admin_cannot_update_variant_with_an_existing_sku(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-TAKEN',
            'name' => 'Đỏ',
            'price' => 100000,
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SKU-AVAILABLE',
            'name' => 'Xanh',
            'price' => 100000,
            'is_default' => false,
            'stock' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.products.variants.update', [$product, $variant]), [
                'name' => 'Xanh',
                'sku' => 'SKU-TAKEN',
                'price' => 100000,
                'status' => 'active',
            ])
            ->assertSessionHasErrors('sku');

        $this->assertSame('SKU-AVAILABLE', $variant->fresh()->sku);
    }

    public function test_saving_simple_product_after_deleting_its_only_variant_creates_a_new_default_variant(): void
    {
        $admin = $this->admin();
        $product = $this->makeProduct();
        $product->update(['product_type' => 'simple']);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $product->sku,
            'name' => 'Mặc định',
            'price' => 100000,
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);

        $editResponse = $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk();
        $editResponse->assertViewHas('existingVariants', fn ($rows) =>
            collect($rows)->pluck('id')->all() === [$variant->id]
        )
            ->assertDontSee('value="DELETE"', false);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk();

        $this->assertModelExists($variant);

        $this->delete(route('admin.products.variants.destroy', [$product, $variant]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSoftDeleted($variant);
        $this->assertFalse($product->variants()->exists());

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => 100000,
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($variant);
        $newDefaultVariant = $product->variants()->where('is_default', true)->firstOrFail();
        $this->assertSame('Mặc định', $newDefaultVariant->name);
        $this->assertNotSame($variant->sku, $newDefaultVariant->sku);
    }

    public function test_admin_update_deletes_product_image_from_its_storage_path(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $product = $this->makeProduct();
        $image = $product->images()->create([
            'url' => 'products/'.$product->id.'/front.jpg',
            'alt' => $product->name,
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put($image->getRawOriginal('url'), 'image');

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Ảnh hiện có')
            ->assertSee('Xóa ảnh')
            ->assertSee('name="remove_images[]"', false)
            ->assertSee('x-bind:disabled="!markedForRemoval"', false)
            ->assertDontSee('type="checkbox" name="remove_images[]"', false);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => 100000,
                'status' => 'active',
                'remove_images' => [$image->id],
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing('products/'.$product->id.'/front.jpg');
        $this->assertModelMissing($image);
    }

    public function test_admin_destroy_deletes_product_image_from_its_storage_path(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $product = $this->makeProduct();
        $image = $product->images()->create([
            'url' => 'products/'.$product->id.'/front.jpg',
            'alt' => $product->name,
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put($image->getRawOriginal('url'), 'image');

        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        Storage::disk('public')->assertMissing('products/'.$product->id.'/front.jpg');
        $this->assertSoftDeleted($product);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function makeProduct(): Product
    {
        return Product::create([
            'name' => 'Image product',
            'sku' => 'IMAGE-PRODUCT',
            'slug' => 'image-product',
            'price' => 100000,
            'status' => 'active',
        ]);
    }

    private function fakeJpegImage(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode(self::MINIMAL_JPEG_BASE64),
        );
    }
}
