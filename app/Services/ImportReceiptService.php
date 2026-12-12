<?php

namespace App\Services;

use App\Mail\StockAvailableMail;
use App\Models\ImportReceipt;
use App\Models\ImportReceiptDetail;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ImportReceiptService
{
    public function __construct(private InventoryService $inventory) {}

    // ========== Tạo / sửa / xoá (chỉ draft) ==========

    public function create(array $data, User $user): ImportReceipt
    {
        return DB::transaction(function () use ($data, $user) {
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
                'created_by' => $user->id,
            ]);

            $this->syncDetails($receipt, $data['details'] ?? []);
            $this->recalculateTotals($receipt);

            return $receipt->fresh('details');
        });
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
        });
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
        });
    }

    // ========== Confirm ==========

    public function confirm(ImportReceipt $receipt, User $user): ImportReceipt
    {
        $receipt = DB::transaction(function () use ($receipt, $user) {
            $receipt = ImportReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if (! $receipt->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Phiếu đã được xác nhận hoặc đã hủy trước đó.',
                ]);
            }

            $details = $receipt->details()->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'details' => 'Phiếu nhập chưa có dòng hàng.',
                ]);
            }

            // Cộng kho — dùng lockForUpdate bên trong applyInbound
            $this->inventory->receive($receipt);

            $receipt->update([
                'status' => ImportReceipt::STATUS_COMPLETED,
                'confirmed_by' => $user->id,
                'confirmed_at' => now(),
            ]);

            return $receipt->fresh('details');
        });

        // Sau commit mới gửi mail — tránh gửi khi transaction rollback
        $this->notifyStockAvailable($receipt);

        return $receipt;
    }

    // ========== Cancel (hủy phiếu đã completed) ==========
    //
    // LƯU Ý: chưa tính lại cost_price sau khi hủy. Nếu sau này cần chính xác
    // giá vốn, phải replay toàn bộ import + adjust theo thứ tự thời gian.
    // Với nghiệp vụ demo hiện tại, chỉ đảo tồn kho là đủ.

    public function cancel(ImportReceipt $receipt, User $user, ?string $reason = null): ImportReceipt
    {
        return DB::transaction(function () use ($receipt, $user, $reason) {
            $receipt = ImportReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if (! $receipt->isCompleted()) {
                throw ValidationException::withMessages([
                    'status' => 'Chỉ hủy được phiếu đã hoàn thành.',
                ]);
            }

            $receipt->loadMissing('details');

            // Kiểm tra từng dòng còn đủ tồn để đảo
            foreach ($receipt->details as $detail) {
                $available = (int) Inventory::query()
                    ->where('warehouse_id', $receipt->warehouse_id)
                    ->where('product_variant_id', $detail->product_variant_id)
                    ->lockForUpdate()
                    ->value('quantity');

                if ($available < $detail->quantity) {
                    throw ValidationException::withMessages([
                        'details' => "Không đủ tồn để hủy: variant #{$detail->product_variant_id} "
                            ."còn {$available}, cần đảo {$detail->quantity}.",
                    ]);
                }
            }

            // Đảo kho
            foreach ($receipt->details as $detail) {
                $this->applyInboundReversal($receipt, $detail, $user);
            }

            $receipt->update([
                'status' => ImportReceipt::STATUS_CANCELLED,
                'note' => trim(($receipt->note ?? '')."\n[Hủy] ".($reason ?? '')),
            ]);

            return $receipt->fresh('details');
        });
    }

    // ========== Internals ==========

    protected function syncDetails(ImportReceipt $receipt, array $rows): void
    {
        $variantIds = collect($rows)
            ->pluck('product_variant_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $variants = ProductVariant::with('product:id,name')
            ->whereIn('id', $variantIds)
            ->get()
            ->keyBy('id');

        $receipt->details()->delete();

        foreach ($rows as $row) {
            $variantId = (int) ($row['product_variant_id'] ?? 0);
            $variant = $variants->get($variantId);

            if (! $variant) {
                continue;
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

    private function notifyStockAvailable(ImportReceipt $receipt): void
    {
        $details = $receipt->details;

        // 1) Alert gắn đúng variant
        $variantIds = $details->pluck('product_variant_id')->unique()->all();
        $variantAlerts = StockAlert::query()
            ->whereIn('variant_id', $variantIds)
            ->whereNull('notified_at')
            ->with('variant.product')
            ->get();

        // 2) Alert cấp product (variant_id IS NULL) — gửi 1 lần / product
        $productIds = $details->map(fn ($d) => $d->variant?->product_id)->filter()->unique()->all();
        $productAlerts = StockAlert::query()
            ->whereIn('product_id', $productIds)
            ->whereNull('variant_id')
            ->whereNull('notified_at')
            ->get();

        foreach ($variantAlerts as $alert) {
            $this->dispatchAlert($alert, $alert->variant);
        }

        foreach ($productAlerts as $alert) {
            // Chọn 1 variant bất kỳ vừa nhập của product này để đưa vào mail
            $detail = $details->firstWhere(fn ($d) => $d->variant?->product_id === $alert->product_id);
            $this->dispatchAlert($alert, $detail?->variant);
        }
    }

    private function dispatchAlert(StockAlert $alert, ?ProductVariant $variant): void
    {
        if (! $variant) {
            return;
        }

        try {
            Mail::to($alert->email)->queue(new StockAvailableMail($variant));
            $alert->update(['notified_at' => now()]);
        } catch (\Throwable $e) {
            Log::error('Stock alert send failed', [
                'alert_id' => $alert->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Đảo 1 dòng khi hủy phiếu: trừ tồn + ghi movement out reference cancel.
     * KHÔNG đụng cost_price (xem chú thích ở cancel()).
     */
    private function applyInboundReversal(ImportReceipt $receipt, ImportReceiptDetail $detail, User $user): void
    {
        $variant = ProductVariant::query()
            ->whereKey($detail->product_variant_id)
            ->lockForUpdate()
            ->firstOrFail();

        $inventory = Inventory::query()
            ->where('warehouse_id', $receipt->warehouse_id)
            ->where('product_variant_id', $detail->product_variant_id)
            ->lockForUpdate()
            ->firstOrFail();

        // Lấy tồn TRƯỚC khi trừ - phải lấy trước khi save
        $stockBefore = (int) $inventory->quantity;

        $inventory->quantity = $stockBefore - (int) $detail->quantity;
        $inventory->save();

        $stockAfter = (int) $inventory->quantity;

        $variant->stock = (int) Inventory::where('product_variant_id', $detail->product_variant_id)
            ->sum('quantity');
        $variant->save();

        StockMovement::create([
            'warehouse_id' => $receipt->warehouse_id,
            'product_variant_id' => $detail->product_variant_id,
            'type' => 'out',
            'quantity' => -(int) $detail->quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'reference_type' => 'import_receipt',
            'reference_id' => $receipt->id,
            'note' => "Đảo kho do hủy phiếu {$receipt->code}",
            'created_by_user_id' => $user->id,
        ]);
    }
}
