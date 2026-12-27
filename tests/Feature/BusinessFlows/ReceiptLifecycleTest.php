<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\ImportReceipt;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ImportReceiptService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReceiptLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private ImportReceiptService $service;

    private User $creator;

    private User $approver;

    private Warehouse $warehouse;

    private ProductVariant $variant;

    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        $this->seed(RolePermissionSeeder::class);
        $this->service = app(ImportReceiptService::class);
        $this->creator = User::factory()->create();
        $this->creator->assignRole('staff');
        $this->approver = User::factory()->create();
        $this->approver->assignRole('admin');
        $this->supplier = Supplier::create(['name' => 'Supplier']);
        $this->warehouse = Warehouse::create(['name' => 'Kho A', 'code' => 'WHA', 'is_active' => true]);
        $product = Product::create(['name' => 'Phone', 'slug' => 'phone', 'status' => 'active']);
        $this->variant = ProductVariant::create([
            'product_id' => $product->id, 'sku' => 'PHONE-A', 'name' => 'Black',
            'stock' => 0, 'status' => 'active', 'is_default' => true,
        ]);
    }

    private function draft(int $quantity = 3, int $cost = 100000, ?Warehouse $warehouse = null): ImportReceipt
    {
        return $this->service->create([
            'warehouse_id' => ($warehouse ?? $this->warehouse)->id,
            'supplier_id' => $this->supplier->id,
            'details' => [[
                'product_variant_id' => $this->variant->id, 'quantity' => $quantity, 'unit_cost' => $cost,
            ]],
        ], $this->creator);
    }

    private function rejected(string $field, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected validation failure for '.$field);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    public function test_editing_draft_replaces_lines_and_recalculates_tax_and_discounts(): void
    {
        $draft = $this->draft();
        $line = $draft->details->sole();
        $edited = $this->service->update($draft, [
            'details' => [[
                'product_variant_id' => $this->variant->id, 'quantity' => 2, 'unit_cost' => 100000,
                'discount_amount' => 10000, 'tax_rate' => 10,
            ]],
            'discount_amount' => 5000, 'shipping_fee' => 15000,
        ]);

        $this->assertModelMissing($line);
        $this->assertSame(209000, $edited->details->sole()->line_total);
        $this->assertSame(200000, $edited->subtotal);
        $this->assertSame(19000, $edited->tax_amount);
        $this->assertSame(219000, $edited->total);
        $this->assertTrue($edited->isDraft());
        $this->assertSame(0, (int) $this->variant->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_deleting_draft_removes_its_lines_only(): void
    {
        $draft = $this->draft();
        $other = $this->draft();
        $this->service->delete($draft);
        $this->assertModelMissing($draft);
        $this->assertModelMissing($draft->details->sole());
        $this->assertModelExists($other);
        $this->assertModelExists($other->details->sole());
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_duplicate_details_and_inactive_warehouse_cannot_post_stock(): void
    {
        $draft = $this->draft();
        $line = $draft->details->sole()->toArray();
        $this->rejected('details', fn () => $this->service->update($draft, ['details' => [$line, $line]]));
        $this->warehouse->update(['is_active' => false]);
        $this->rejected('warehouse_id', fn () => $this->service->confirm($draft, $this->approver));
        $this->assertTrue($draft->fresh()->isDraft());
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('inventories', 0);
    }

    public function test_reversal_rejects_legacy_cost_without_a_snapshot(): void
    {
        $receipt = $this->service->confirm($this->draft(), $this->approver);
        StockMovement::query()->update(['variant_stock_before' => null]);
        $this->assertFalse($this->service->canCancel($receipt));
        $this->rejected('details', fn () => $this->service->cancel($receipt, $this->approver));
        $this->assertTrue($receipt->fresh()->isCompleted());
        $this->assertSame(3, Inventory::sole()->quantity);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_empty_receipt_cannot_be_confirmed(): void
    {
        $draft = $this->service->update($this->draft(), ['details' => []]);
        $this->rejected('details', fn () => $this->service->confirm($draft, $this->approver));
        $this->assertTrue($draft->fresh()->isDraft());
        $this->assertNull($draft->fresh()->confirmed_by);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public static function invalidOperations(): array
    {
        return [['update'], ['delete'], ['confirm']];
    }

    #[DataProvider('invalidOperations')]
    public function test_stale_draft_cannot_modify_a_confirmed_receipt(string $operation): void
    {
        $draft = $this->draft();
        $this->service->confirm($draft, $this->approver);
        $this->rejected('status', fn () => match ($operation) {
            'update' => $this->service->update($draft, ['details' => []]),
            'delete' => $this->service->delete($draft),
            'confirm' => $this->service->confirm($draft, $this->approver),
        });
        $this->assertTrue($draft->fresh()->isCompleted());
        $this->assertSame(3, $draft->details()->sole()->quantity);
        $this->assertSame(3, (int) $this->variant->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_cancellation_requires_a_confirmed_receipt(): void
    {
        $draft = $this->draft();
        $this->rejected('status', fn () => $this->service->cancel($draft, $this->approver));
        $this->assertTrue($draft->fresh()->isDraft());
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cancellation_reverses_only_the_receiving_warehouse_once(): void
    {
        $other = Warehouse::create(['name' => 'Kho B', 'code' => 'WHB', 'is_active' => true]);
        $this->service->confirm($this->draft(2, 80000, $other), $this->approver);
        $receipt = $this->service->confirm($this->draft(), $this->approver);
        $this->assertSame(5, (int) $this->variant->fresh()->stock);
        $this->assertSame(92000.0, (float) $this->variant->fresh()->cost_price);
        $this->assertTrue($receipt->creatorProfile->user->is($this->creator));
        $this->assertTrue($receipt->confirmerProfile->user->is($this->approver));
        $this->assertTrue($this->creator->adminProfile->receiptsCreated()->whereKey($receipt->id)->exists());
        $this->assertTrue($this->approver->adminProfile->receiptsConfirmed()->whereKey($receipt->id)->exists());

        $cancelled = $this->service->cancel($receipt, $this->approver, 'Sai chứng từ');
        $this->assertTrue($cancelled->isCancelled());
        $this->assertSame('80000.00', $this->variant->fresh()->cost_price);
        $this->assertDatabaseHas('stock_movements', ['type' => 'in', 'reference_id' => $receipt->id, 'created_by_admin_id' => $this->approver->id]);
        $this->assertStringContainsString('Sai chứng từ', $cancelled->note);
        $this->rejected('status', fn () => $this->service->cancel($receipt, $this->approver));
        $this->assertSame(2, (int) $this->variant->fresh()->stock);
        foreach ([[$this->warehouse, 0], [$other, 2]] as [$warehouse, $quantity]) {
            $this->assertDatabaseHas('inventories', [
                'warehouse_id' => $warehouse->id, 'product_variant_id' => $this->variant->id,
                'quantity' => $quantity,
            ]);
        }
        $movement = $this->approver->adminProfile->stockMovements()
            ->where('reference_type', 'import_receipt')->where('reference_id', $receipt->id)
            ->where('type', 'out')->sole();
        $this->assertSame([-3, 3, 0], [$movement->quantity, $movement->stock_before, $movement->stock_after]);
        $this->assertTrue($movement->createdByAdmin->user->is($this->approver));
        $this->assertTrue($movement->createdBy->is($this->approver));
        $this->assertSame(3, StockMovement::count());
    }

    public function test_cancellation_fails_if_stock_has_already_been_used(): void
    {
        $receipt = $this->service->confirm($this->draft(), $this->approver);
        Inventory::where('product_variant_id', $this->variant->id)->update(['quantity' => 2]);
        $this->variant->update(['stock' => 2]);
        $this->rejected('details', fn () => $this->service->cancel($receipt, $this->approver));
        $this->assertTrue($receipt->fresh()->isCompleted());
        $this->assertSame(2, Inventory::sole()->quantity);
        $this->assertSame(2, (int) $this->variant->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_failure_while_writing_movement_rolls_back_inventory_and_cost(): void
    {
        $draft = $this->draft();
        $cost = $this->variant->fresh()->cost_price;
        StockMovement::query();
        $events = StockMovement::getEventDispatcher();
        StockMovement::setEventDispatcher(clone $events);
        try {
            StockMovement::creating(static function () {
                throw new \RuntimeException('Movement write failed');
            });
            $this->service->confirm($draft, $this->approver);
            $this->fail('The movement write should have failed.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Movement write failed', $e->getMessage());
        } finally {
            StockMovement::setEventDispatcher($events);
        }

        $this->assertTrue($draft->fresh()->isDraft());
        $this->assertNull($draft->fresh()->confirmed_at);
        $this->assertSame($cost, $this->variant->fresh()->cost_price);
        $this->assertSame(0, (int) $this->variant->fresh()->stock);
        $this->assertDatabaseCount('inventories', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
