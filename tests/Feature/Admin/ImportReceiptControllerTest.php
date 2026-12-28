<?php

namespace Tests\Feature\Admin;

use App\Mail\StockAvailableMail;
use App\Models\ImportReceipt;
use App\Models\ImportReceiptDetail;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\AdminActivityNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ImportReceiptControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_tax_rate_null_is_preserved_for_non_taxable_import_lines(): void
    {
        $creator = $this->userWithRole('staff');
        $supplier = Supplier::create(['name' => 'Test supplier']);
        $warehouse = Warehouse::create([
            'name' => 'Test warehouse',
            'code' => 'WH-TAX',
            'is_active' => true,
        ]);
        $variant = $this->makeVariant();

        $response = $this->actingAs($creator)->post(route('admin.import_receipts.store'), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'details' => [
                [
                    'product_variant_id' => $variant->id,
                    'quantity' => 2,
                    'unit_cost' => 1000,
                    'tax_rate' => null,
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $detail = ImportReceiptDetail::query()->firstOrFail();
        $this->assertNull($detail->tax_rate);
    }

    public function test_creating_receipt_notifies_admin_with_receipt_link(): void
    {
        $creator = $this->userWithRole('staff');
        $notificationRecipient = $this->userWithRole('admin');
        $supplier = Supplier::create(['name' => 'Test supplier']);
        $warehouse = Warehouse::create([
            'name' => 'Test warehouse',
            'code' => 'WH-TEST',
            'is_active' => true,
        ]);
        $variant = $this->makeVariant();

        $response = $this->actingAs($creator)->post(route('admin.import_receipts.store'), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'details' => [
                [
                    'product_variant_id' => $variant->id,
                    'quantity' => 2,
                    'unit_cost' => 1000,
                ],
            ],
        ]);

        $receipt = ImportReceipt::query()->firstOrFail();
        $response->assertRedirect(route('admin.import_receipts.edit', $receipt))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('import_receipts', [
            'id' => $receipt->id,
            'status' => ImportReceipt::STATUS_DRAFT,
        ]);
        $notification = $notificationRecipient->notifications()->firstOrFail();
        $this->assertSame(AdminActivityNotification::class, $notification->type);
        $this->assertSame('Phiếu nhập mới', $notification->data['title']);
        $this->assertSame('Phiếu nhập #'.$receipt->id.' vừa được tạo', $notification->data['message']);
        $this->assertSame(route('admin.import_receipts.show', $receipt), $notification->data['url']);
        $this->assertSame($creator->full_name, $notification->data['actor']);
        $this->assertArrayHasKey('time', $notification->data);
    }

    public function test_confirming_receipt_notifies_staff_after_stock_is_received(): void
    {
        $admin = $this->userWithRole('admin');
        $notificationRecipient = $this->userWithRole('staff');
        $supplier = Supplier::create(['name' => 'Test supplier']);
        $warehouse = Warehouse::create([
            'name' => 'Test warehouse',
            'code' => 'WH-TEST',
            'is_active' => true,
        ]);
        $variant = $this->makeVariant();
        $receipt = ImportReceipt::create([
            'code' => 'PN-2026-TEST-001',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => ImportReceipt::STATUS_DRAFT,
            'created_by' => $admin->id,
        ]);
        ImportReceiptDetail::create([
            'import_receipt_id' => $receipt->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Test product',
            'sku' => $variant->sku,
            'quantity' => 2,
            'unit_cost' => 1000,
        ]);
        Notification::fake();

        $response = $this->actingAs($admin)
            ->post(route('admin.import_receipts.confirm', $receipt));

        $response->assertRedirect(route('admin.import_receipts.show', $receipt))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('import_receipts', [
            'id' => $receipt->id,
            'status' => ImportReceipt::STATUS_COMPLETED,
        ]);
        $this->assertDatabaseHas('inventories', [
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        $this->get(route('admin.import_receipts.show', $receipt))->assertOk()->assertViewHas('canCancel', true);
        $this->post(route('admin.import_receipts.cancel', $receipt))->assertSessionHasErrors('reason');
        $this->assertTrue($receipt->fresh()->isCompleted());
        Notification::assertSentTo(
            $notificationRecipient,
            AdminActivityNotification::class,
            fn (AdminActivityNotification $notification): bool => $notification->title === 'Phiếu nhập đã xác nhận'
                && $notification->message === 'Phiếu nhập #'.$receipt->id.' vừa được xác nhận'
                && $notification->url === route('admin.import_receipts.show', $receipt)
                && $notification->actor === $admin->full_name,
        );
    }

    public function test_receipt_queues_mail_only_when_a_variant_returns_to_stock(): void
    {
        Mail::fake();
        Notification::fake();
        $admin = $this->userWithRole('admin');
        $supplier = Supplier::create(['name' => 'Test supplier']);
        $warehouse = Warehouse::create(['name' => 'Test warehouse', 'code' => 'WH-TEST', 'is_active' => true]);
        $variant = $this->makeVariant();
        foreach ([1, 2] as $number) {
            $alert = StockAlert::create([
                'product_id' => $variant->product_id, 'variant_id' => $variant->id,
                'email' => "buyer{$number}@example.com",
            ]);
            $receipt = ImportReceipt::create([
                'code' => 'PN-TEST-'.$number, 'supplier_id' => $supplier->id, 'warehouse_id' => $warehouse->id,
                'status' => ImportReceipt::STATUS_DRAFT, 'created_by' => $admin->id,
            ]);
            ImportReceiptDetail::create([
                'import_receipt_id' => $receipt->id, 'product_variant_id' => $variant->id,
                'product_name' => 'Test product', 'sku' => $variant->sku, 'quantity' => 2, 'unit_cost' => 1000,
            ]);
            $this->actingAs($admin)->post(route('admin.import_receipts.confirm', $receipt))
                ->assertSessionHasNoErrors();
            $this->assertSame($number * 2, $variant->fresh()->stock);
            $this->assertSame($number === 1, $alert->fresh()->notified_at !== null);
        }

        Mail::assertQueued(StockAvailableMail::class, 1);
        Mail::assertQueued(StockAvailableMail::class, fn ($mail) => $mail->hasTo('buyer1@example.com'));
    }

    public function test_warehouse_can_create_receipts_but_cannot_confirm_them(): void
    {
        $warehouseUser = $this->userWithRole('warehouse');
        $supplier = Supplier::create(['name' => 'Test supplier']);
        $warehouse = Warehouse::create([
            'name' => 'Test warehouse',
            'code' => 'WH-TEST',
            'is_active' => true,
        ]);
        $variant = $this->makeVariant();

        $response = $this->actingAs($warehouseUser)->post(route('admin.import_receipts.store'), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'details' => [
                [
                    'product_variant_id' => $variant->id,
                    'quantity' => 2,
                    'unit_cost' => 1000,
                ],
            ],
        ]);

        $receipt = ImportReceipt::query()->firstOrFail();
        $response->assertRedirect(route('admin.import_receipts.edit', $receipt))
            ->assertSessionHasNoErrors();
        $this->get(route('admin.import_receipts.edit', $receipt))->assertOk()->assertDontSee('@click="openConfirm()"', false);
        $this->post(route('admin.import_receipts.confirm', $receipt))->assertForbidden();

        $this->assertDatabaseHas('import_receipts', [
            'id' => $receipt->id,
            'status' => ImportReceipt::STATUS_DRAFT,
        ]);
        $this->assertDatabaseMissing('inventories', [
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_create_form_uses_product_cost_when_variant_cost_is_missing(): void
    {
        $warehouseUser = $this->userWithRole('warehouse');
        $warehouse = Warehouse::create([
            'name' => 'Primary warehouse',
            'code' => 'WH-PRIMARY',
            'is_active' => true,
        ]);
        $otherWarehouse = Warehouse::create([
            'name' => 'Other warehouse',
            'code' => 'WH-OTHER',
            'is_active' => true,
        ]);
        $product = Product::create([
            'name' => 'Product with parent cost',
            'slug' => 'product-with-parent-cost',
            'price' => 50000,
            'cost_price' => 12000,
            'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'PRODUCT-PARENT-COST',
            'name' => 'Default',
            'price' => 50000,
            'cost_price' => null,
            'is_default' => true,
            'status' => 'active',
        ]);
        Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 7,
        ]);
        Inventory::create([
            'warehouse_id' => $otherWarehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 12,
        ]);

        $this->actingAs($warehouseUser)
            ->get(route('admin.import_receipts.create'))
            ->assertOk()
            ->assertDontSee('id="supplier_id" x-model="warehouseId"', false)
            ->assertSee('id="warehouse_id" x-model="warehouseId"', false)
            ->assertSee('x-text="stockOf(v.id)"', false)
            ->assertDontSee('x-model.number="draftMap[v.id].quantity"', false)
            ->assertDontSee('x-model="draftMap[v.id].unit_cost"', false)
            ->assertSee('x-model="row.unit_cost"', false)
            ->assertSee('x-model.number="row.quantity"', false)
            ->assertSee('x-model="row.tax_rate"', false)
            ->assertDontSee('x-model.number="row.unit_cost"', false)
            ->assertViewHas('products', fn ($products): bool => $products
                ->firstWhere('id', $product->id)['variants']
                ->firstWhere('id', $variant->id)['cost_price'] === 12000
                && $products->firstWhere('id', $product->id)['variants']
                    ->firstWhere('id', $variant->id)['stocks'] === [
                        $warehouse->id => 7,
                        $otherWarehouse->id => 12,
                    ]);
    }

    public function test_draft_receipts_have_edit_actions_on_details_and_list_pages(): void
    {
        $warehouseUser = $this->userWithRole('warehouse');
        $supplier = Supplier::create(['name' => 'Test supplier']);
        $warehouse = Warehouse::create([
            'name' => 'Test warehouse',
            'code' => 'WH-TEST',
            'is_active' => true,
        ]);
        $draftReceipt = ImportReceipt::create([
            'code' => 'PN-2026-TEST-DRAFT',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => ImportReceipt::STATUS_DRAFT,
            'created_by' => $warehouseUser->id,
        ]);
        $completedReceipt = ImportReceipt::create([
            'code' => 'PN-2026-TEST-COMPLETED',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'status' => ImportReceipt::STATUS_COMPLETED,
            'created_by' => $warehouseUser->id,
        ]);

        $this->actingAs($warehouseUser)
            ->get(route('admin.import_receipts.show', $draftReceipt))
            ->assertOk()
            ->assertDontSee(route('admin.import_receipts.edit', $completedReceipt), false)
            ->assertSee('href="'.route('admin.import_receipts.edit', $draftReceipt).'"', false)
            ->assertSee('Sửa', false);

        $this->get(route('admin.import_receipts.index'))
            ->assertOk()
            ->assertSee(route('admin.import_receipts.edit', $draftReceipt), false)
            ->assertDontSee(route('admin.import_receipts.edit', $completedReceipt), false);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeVariant(): ProductVariant
    {
        $product = Product::create([
            'name' => 'Test product',
            'slug' => 'test-product',
            'status' => 'active',
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TEST-VARIANT',
            'name' => 'Default',
            'is_default' => true,
            'stock' => 0,
            'status' => 'active',
        ]);
    }
}
