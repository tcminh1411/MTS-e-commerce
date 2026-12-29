<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\ImportReceipt;
use App\Models\ImportReceiptDetail;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportReceiptService
{
    public function __construct(private InventoryService $inventory, private StockReservationService $reservations) {}

    // Chỉ tạo, sửa hoặc xóa phiếu nháp.

    public function create(array $data, User $user): ImportReceipt
    {
        return DB::transaction(function () use ($data, $user) {
            $this->checkWarehouse((int) $data['warehouse_id']);
            $receipt = ImportReceipt::create([
                'code' => $data['code'] ?? ImportReceipt::nextCode(),
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'status' => ImportReceipt::STATUS_DRAFT,
                'invoice_symbol' => $data['invoice_symbol'] ?? null,
                'invoice_number' => $data['invoice_number'] ?? null,
                'invoice_date' => $data['invoice_date'] ?? null,
                'discount_amount' => (int) ($data['discount_amount'] ?? 0),
                'shipping_fee' => (int) ($data['shipping_fee'] ?? 0),
                'note' => $data['note'] ?? null,
                'created_by' => Admin::record($user->id),
            ]);

            $this->syncDetails($receipt, $data['details'] ?? []);
            $this->recalculateTotals($receipt);

            return $receipt->fresh('details');
        }, 3);
    }

    public function update(ImportReceipt $receipt, array $data): ImportReceipt
    {
        return DB::transaction(function () use ($receipt, $data) {
            $receipt = ImportReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if (! $receipt->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ sửa được phiếu ở trạng thái nháp.',
                ]);
            }

            $this->checkWarehouse((int) ($data['warehouse_id'] ?? $receipt->warehouse_id));
            $receipt->fill([
                'supplier_id' => $data['supplier_id'] ?? $receipt->supplier_id,
                'warehouse_id' => $data['warehouse_id'] ?? $receipt->warehouse_id,
                'invoice_symbol' => $data['invoice_symbol'] ?? $receipt->invoice_symbol,
                'invoice_number' => $data['invoice_number'] ?? $receipt->invoice_number,
                'invoice_date' => $data['invoice_date'] ?? $receipt->invoice_date,
                'discount_amount' => (int) ($data['discount_amount'] ?? $receipt->discount_amount),
                'shipping_fee' => (int) ($data['shipping_fee'] ?? $receipt->shipping_fee),
                'note' => $data['note'] ?? $receipt->note,
            ]);

            if (array_key_exists('details', $data)) {
                $this->syncDetails($receipt, $data['details']);
            }

            $receipt->save();
            $this->recalculateTotals($receipt);

            return $receipt->fresh('details');
        }, 3);
    }

    public function delete(ImportReceipt $receipt): void
    {
        DB::transaction(function () use ($receipt) {
            $receipt = ImportReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if (! $receipt->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ xoá được phiếu ở trạng thái nháp.',
                ]);
            }

            // FK detail cascadeOnDelete → chỉ cần xoá header
            $receipt->delete();
        }, 3);
    }

    public function confirm(ImportReceipt $receipt, User $user): ImportReceipt
    {
        return DB::transaction(function () use ($receipt, $user) {
            $receipt = ImportReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if (! $receipt->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Phiếu đã được xác nhận hoặc đã hủy trước đó.',
                ]);
            }

            $receipt->update([
                'status' => ImportReceipt::STATUS_COMPLETED,
                'confirmed_by' => Admin::record($user->id),
                'confirmed_at' => now(),
            ]);
            $this->inventory->postReceipt($receipt, $receipt->confirmed_by, false);

            return $receipt->fresh('details');
        }, 3);
    }

    /** Read-only preview. The write path checks again under row locks. */
    public function canCancel(ImportReceipt $receipt): bool
    {
        if (! $receipt->isCompleted() || ! $receipt->warehouse?->is_active || $receipt->details->isEmpty()) {
            return false;
        }
        $history = StockMovement::where('reference_type', 'import_receipt')
            ->where('reference_id', $receipt->id)->get()->keyBy('product_variant_id');
        $variants = ProductVariant::withTrashed()->with('balances')->whereKey($receipt->details->pluck('product_variant_id')->all())
            ->get()->keyBy('id');

        $held = $this->reservations->heldByWarehouse($variants->keys())[$receipt->warehouse_id] ?? [];

        return $variants->count() === $receipt->details->count() && $history->count() === $variants->count()
            && $receipt->details->every(function ($line) use ($variants, $history, $receipt, $held) {
                $variant = $variants[$line->product_variant_id];
                $balance = $variant->balances->firstWhere('warehouse_id', $receipt->warehouse_id);

                return $balance && $balance->quantity >= $line->quantity + ($held[$variant->id] ?? 0)
                    && $variant->available_stock >= $line->quantity && $history->get($variant->id)?->matchesReceipt(
                        $receipt->warehouse_id, $line->quantity, $variant->balances->sum('quantity'), $variant->cost_price
                    );
            });
    }

    public function cancel(ImportReceipt $receipt, User $user, ?string $reason = null): ImportReceipt
    {
        return DB::transaction(function () use ($receipt, $user, $reason) {
            $receipt = ImportReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if (! $receipt->isCompleted()) {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ hủy được phiếu đã hoàn thành.',
                ]);
            }

            $receipt->update([
                'status' => ImportReceipt::STATUS_CANCELLED,
                'note' => trim(($receipt->note ?? '')."\n[Hủy] ".($reason ?? '')),
            ]);
            $this->inventory->postReceipt($receipt, Admin::record($user->id), true);

            return $receipt->fresh('details');
        }, 3);
    }

    protected function syncDetails(ImportReceipt $receipt, array $rows): void
    {
        $variantIds = collect($rows)
            ->pluck('product_variant_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($variantIds->count() !== count($rows)) {
            throw ValidationException::withMessages(['details' => 'Phiếu chứa biến thể trùng hoặc không hợp lệ.']);
        }
        $variants = ProductVariant::with('product:id,name')
            ->whereIn('id', $variantIds)->orderBy('id')->lockForUpdate()
            ->get()
            ->keyBy('id');

        $receipt->details()->delete();

        foreach ($rows as $row) {
            $variantId = (int) ($row['product_variant_id'] ?? 0);
            $variant = $variants->get($variantId);

            if (! $variant?->product || ($row['quantity'] ?? 0) < 1 || ($row['unit_cost'] ?? -1) < 0) {
                throw ValidationException::withMessages(['details' => 'Sản phẩm, số lượng hoặc giá nhập không hợp lệ.']);
            }

            $detail = new ImportReceiptDetail([
                'import_receipt_id' => $receipt->id,
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product?->name ?? ($variant->name ?: 'Sản phẩm'),
                'sku' => $variant->sku ?? '',
                'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                'unit_cost' => max(0, (int) ($row['unit_cost'] ?? 0)),
                'discount_amount' => max(0, (int) ($row['discount_amount'] ?? 0)),
                'tax_rate' => $row['tax_rate'] ?? null,
            ]);

            $detail->recalculate();
            $detail->save();
        }
    }

    /**
     * '' → null, '0' → 0, '10' → 10. Phân biệt rõ "không chịu thuế" vs "thuế 0%".
     */
    private function normalizeTaxRate(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    protected function recalculateTotals(ImportReceipt $receipt): void
    {
        $details = $receipt->details()->get();

        $subtotal = (int) $details->sum(fn ($d) => (int) $d->unit_cost * (int) $d->quantity);
        $lineDiscount = (int) $details->sum('discount_amount');
        $taxAmount = (int) $details->sum('tax_amount');

        $headerDiscount = max(0, (int) $receipt->discount_amount);
        $shippingFee = max(0, (int) $receipt->shipping_fee);

        $netGoods = max(0, $subtotal - $lineDiscount - $headerDiscount);
        $total = $netGoods + $taxAmount + $shippingFee;

        $receipt->update([
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total' => $total,
        ]);
    }

    private function checkWarehouse(int $id): void
    {
        if (! Warehouse::lockForUpdate()->find($id)?->is_active) {
            throw ValidationException::withMessages(['warehouse_id' => 'Kho không tồn tại hoặc đã ngừng hoạt động.']);
        }
    }
}
