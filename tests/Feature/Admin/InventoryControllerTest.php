<?php

namespace Tests\Feature\Admin;

use App\Mail\StockAvailableMail;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_staff_can_access_inventory(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('staff');

        $this->actingAs($staff)
            ->get(route('admin.inventories.index'))
            ->assertOk();
    }

    public function test_warehouse_can_view_and_adjust_inventory(): void
    {
        $warehouseUser = User::factory()->create();
        $warehouseUser->assignRole('warehouse');

        $this->actingAs($warehouseUser)
            ->get(route('admin.inventories.index'))
            ->assertOk();

        $this->get(route('admin.inventories.create'))
            ->assertOk();

        $this->post(route('admin.inventories.store'), [])
            ->assertRedirect()
            ->assertSessionHasErrors();
    }

    public function test_index_renders(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.inventories.index'))
            ->assertOk();
    }

    public function test_index_displays_product_image_for_inventory(): void
    {
        $admin = $this->admin();
        [, $variant] = $this->setupInventory(qty: 5);
        $imagePath = 'products/inventory-product.jpg';

        ProductImage::create([
            'product_id' => $variant->product_id,
            'url' => $imagePath,
            'alt' => 'Product image',
            'is_primary' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.inventories.index'))
            ->assertOk()
            ->assertSee('Hình ảnh')
            ->assertSee(asset('storage/'.$imagePath), false)
            ->assertSee('alt="P"', false);
    }

    public function test_inventory_quantity_input_is_enabled_for_selected_variants(): void
    {
        $admin = $this->admin();
        $this->setupInventory(qty: 0);

        $this->actingAs($admin)
            ->get(route('admin.inventories.create'))
            ->assertOk()
            ->assertSee(':disabled="!selectedVariantIds.includes(String(variant.id))"', false);
    }

    public function test_deleted_product_is_hidden_from_inventory_and_stock_entry_options(): void
    {
        $admin = $this->admin();
        [$warehouse, $variant] = $this->setupInventory(qty: 5);
        $product = $variant->product;
        $product->update(['name' => 'Deleted inventory product']);
        $product->delete();

        $this->actingAs($admin)
            ->get(route('admin.inventories.index'))
            ->assertOk()
            ->assertDontSee($variant->sku)
            ->assertDontSee($variant->product->name);

        $this->actingAs($admin)
            ->get(route('admin.inventories.create'))
            ->assertOk()
            ->assertDontSee($variant->sku)
            ->assertDontSee('N/A');

        $this->assertDatabaseHas('inventories', [
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 5,
        ]);
    }

    public function test_deleted_product_variant_cannot_be_used_for_manual_inventory_adjustment(): void
    {
        $admin = $this->admin();
        [$warehouse, $variant] = $this->setupInventory(qty: 5);
        $variant->product->delete();

        $this->actingAs($admin)
            ->post(route('admin.inventories.store'), [
                'warehouse_id' => $warehouse->id,
                'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
                'type' => 'in',
                'variants' => [['id' => $variant->id, 'quantity' => 10]],
            ])
            ->assertSessionHasErrors('product_variant_id');

        $this->assertSame(5, $warehouse->inventories()->first()->quantity);
        $this->assertDatabaseMissing('stock_movements', [
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'type' => 'in',
            'reference_type' => 'manual',
        ]);
    }

    public function test_import_increases_inventory_and_variant_stock(): void
    {
        $admin = $this->admin();
        [$warehouse, $variant] = $this->setupInventory(qty: 5);

        $this->actingAs($admin)
            ->post(route('admin.inventories.store'), [
                'warehouse_id' => $warehouse->id,
                'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
                'type' => 'in',
                'variants' => [['id' => $variant->id, 'quantity' => 10]],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(15, Inventory::first()->quantity);
        $this->assertSame(15, $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'type' => 'in',
            'quantity' => 10,
            'reference_type' => 'manual',
        ]);
    }

    public function test_export_decreases_inventory(): void
    {
        $admin = $this->admin();
        [$warehouse, $variant] = $this->setupInventory(qty: 10);

        $this->actingAs($admin)
            ->post(route('admin.inventories.store'), [
                'warehouse_id' => $warehouse->id,
                'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
                'type' => 'out',
                'variants' => [['id' => $variant->id, 'quantity' => 3]],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(7, Inventory::first()->quantity);
        $this->assertSame(7, $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $warehouse->id, 'product_variant_id' => $variant->id,
            'type' => 'out', 'quantity' => -3, 'stock_before' => 10, 'stock_after' => 7,
        ]);
    }

    public function test_export_rejects_when_stock_insufficient(): void
    {
        $admin = $this->admin();
        [$warehouse, $variant] = $this->setupInventory(qty: 2);

        $this->actingAs($admin)
            ->post(route('admin.inventories.store'), [
                'warehouse_id' => $warehouse->id,
                'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
                'type' => 'out',
                'variants' => [['id' => $variant->id, 'quantity' => 5]],
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(2, Inventory::first()->quantity);
    }

    public function test_adjust_sets_absolute_quantity(): void
    {
        $admin = $this->admin();
        [$warehouse, $variant] = $this->setupInventory(qty: 10);

        $this->actingAs($admin)
            ->post(route('admin.inventories.store'), [
                'warehouse_id' => $warehouse->id,
                'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
                'type' => 'adjust',
                'variants' => [['id' => $variant->id, 'quantity' => 42]],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(42, Inventory::first()->quantity);
        $this->assertSame(42, $variant->fresh()->stock);
    }

    public function test_zero_to_positive_sends_stock_alert(): void
    {
        Mail::fake();
        $admin = $this->admin();
        [$warehouse, $variant] = $this->setupInventory(qty: 0);
        StockAlert::create([
            'product_id' => $variant->product_id,
            'variant_id' => $variant->id,
            'email' => 'buyer@example.com',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.inventories.store'), [
                'warehouse_id' => $warehouse->id,
                'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
                'type' => 'in',
                'variants' => [['id' => $variant->id, 'quantity' => 10]],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(10, $variant->fresh()->stock);
        Mail::assertSent(StockAvailableMail::class, fn ($mail) => $mail->hasTo('buyer@example.com') && $mail->variant->is($variant)
        );
        Mail::assertSent(StockAvailableMail::class, 1);
        $this->assertNotNull(StockAlert::where('variant_id', $variant->id)->value('notified_at'));
    }

    public function test_manual_adjustment_requires_login_and_permission(): void
    {
        $url = route('admin.inventories.store');
        $this->post($url, [])->assertRedirect(route('login'));
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $this->actingAs($customer)->post($url, [])->assertForbidden();
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_negative_batch_quantity_is_rejected_before_writing(): void
    {
        [$warehouse, $variant] = $this->setupInventory(3);
        $this->actingAs($this->admin())->post(route('admin.inventories.store'), [
            'warehouse_id' => $warehouse->id,
            'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
            'type' => 'adjust',
            'variants' => [['id' => $variant->id, 'quantity' => -1]],
        ])->assertSessionHasErrors('variants.0.quantity');
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_failed_second_export_rolls_back_the_entire_batch(): void
    {
        [$warehouse, $first] = $this->setupInventory(5);
        $second = $first->replicate();
        $second->fill(['sku' => 'SECOND-OUT', 'is_default' => false, 'stock' => 1])->save();
        Inventory::create([
            'warehouse_id' => $warehouse->id, 'product_variant_id' => $second->id, 'quantity' => 1,
        ]);

        $this->actingAs($this->admin())->post(route('admin.inventories.store'), [
            'warehouse_id' => $warehouse->id,
            'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
            'type' => 'out',
            'variants' => [
                ['id' => $first->id, 'quantity' => 2],
                ['id' => $second->id, 'quantity' => 2],
            ],
        ])->assertSessionHasErrors('quantity');

        foreach ([$first, $second] as $variant) {
            $this->assertSame($variant->stock, $variant->fresh()->stock);
            $this->assertDatabaseHas('inventories', [
                'warehouse_id' => $warehouse->id, 'product_variant_id' => $variant->id,
                'quantity' => $variant->stock,
            ]);
        }
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_bulk_adjustment_requires_both_permissions_and_writes_nothing_on_denial(): void
    {
        [$warehouse, $first] = $this->setupInventory(5);
        $second = $first->replicate();
        $second->fill(['sku' => 'SECOND-BULK', 'is_default' => false])->save();
        Inventory::create([
            'warehouse_id' => $warehouse->id, 'product_variant_id' => $second->id, 'quantity' => 5,
        ]);
        $payload = [
            'warehouse_id' => $warehouse->id,
            'note' => 'Kiểm kê kho', 'request_id' => (string) Str::uuid(),
            'type' => 'out',
            'variants' => [
                ['id' => $first->id, 'quantity' => 2],
                ['id' => $second->id, 'quantity' => 1],
            ],
        ];
        $user = User::factory()->create();
        $user->assignRole('warehouse');
        $user->permissions_override = true;
        $user->save();
        foreach ([['inventory.adjust'], ['inventory.bulk'], []] as $permissions) {
            $user->syncPermissions($permissions);
            $this->actingAs($user->fresh())->post(route('admin.inventories.store'), $payload)->assertForbidden();
            $this->assertDatabaseCount('stock_movements', 0);
            $this->assertSame(5, $first->fresh()->stock);
            $this->assertSame(5, $second->fresh()->stock);
        }
        $user->syncPermissions(['inventory.adjust', 'inventory.bulk']);
        $this->actingAs($user->fresh())->post(route('admin.inventories.store'), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(3, $first->fresh()->stock);
        $this->assertSame(4, $second->fresh()->stock);
    }

    public function test_manual_batch_requires_reason_and_rejects_replays_and_inactive_warehouses(): void
    {
        [$warehouse,$variant] = $this->setupInventory(4);
        $this->actingAs($admin = $this->admin());
        $url = route('admin.inventories.store');
        $payload = ['warehouse_id' => $warehouse->id, 'type' => 'adjust', 'request_id' => (string) Str::uuid(), 'variants' => [['id' => $variant->id, 'quantity' => 0]]];
        $this->post($url, $payload)->assertSessionHasErrors('note');
        $payload['note'] = 'Kiểm kê cuối ngày';
        $this->post($url, $payload)->assertSessionHasNoErrors();
        $this->post($url, $payload)->assertSessionHasErrors('request_id');
        $this->assertSame(0, $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['stock_before' => 4, 'stock_after' => 0, 'quantity' => -4, 'created_by_admin_id' => $admin->id, 'note' => $payload['note']]);
        $warehouse->update(['is_active' => false]);
        $this->post($url, ['request_id' => (string) Str::uuid()] + $payload)->assertSessionHasErrors('warehouse_id');
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_batch_rejects_duplicate_lines_zero_exports_and_missing_request_ids(): void
    {
        [$warehouse,$variant] = $this->setupInventory(5);
        $this->actingAs($this->admin());
        $url = route('admin.inventories.store');
        $line = ['id' => $variant->id, 'quantity' => 1];
        $data = ['type' => 'out', 'warehouse_id' => $warehouse->id, 'note' => 'Kiểm kê', 'variants' => [$line]];
        $this->post($url, $data)->assertSessionHasErrors('request_id');
        $data['request_id'] = (string) Str::uuid();
        $this->post($url, ['variants' => [$line, $line]] + $data)->assertSessionHasErrors('variants.0.id');
        $this->post($url, ['variants' => [['quantity' => 0] + $line]] + $data)->assertSessionHasErrors('variants.0.quantity');
        $this->post($url, ['warehouse_id' => [$warehouse->id]] + $data)->assertSessionHasErrors('warehouse_id');
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(5, Inventory::sole()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    private function setupInventory(int $qty): array
    {
        $warehouse = Warehouse::create([
            'name' => 'W', 'code' => 'W-'.Str::random(4), 'is_active' => true,
        ]);
        $p = Product::create([
            'name' => 'P', 'slug' => 'p-'.Str::random(6), 'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $p->id,
            'sku' => 'SKU-'.Str::upper(Str::random(6)),
            'name' => 'D', 'is_default' => true, 'stock' => $qty, 'status' => 'active',
        ]);
        Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => $qty,
        ]);

        return [$warehouse, $variant];
    }
}
