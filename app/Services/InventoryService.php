<?php

namespace App\Services;

use App\Mail\StockAvailableMail;
use App\Models\Admin;
use App\Models\ImportReceipt;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /** Chỉ dùng để hiển thị. Khi lưu, deduct() vẫn kiểm tra và khóa tồn kho. */
    public function availableShippingWarehouseIds(Order $order, Collection $warehouses): array
    {
        $order->loadMissing('items.variant');
        if ($warehouses->isEmpty() || $order->items->isEmpty()
            || $order->items->contains(fn ($item) => ! $item->variant)) {
            return [];
        }

        $required = $order->items->groupBy('variant_id')
            ->map(fn ($lines) => (int) $lines->sum('quantity'));

        $stock = Inventory::query()
            ->whereIn('warehouse_id', $warehouses->pluck('id'))
            ->whereIn('product_variant_id', $required->keys())
            ->get(['warehouse_id', 'product_variant_id', 'quantity'])
            ->groupBy('warehouse_id');

        // Phần hàng đã trừ cho chính đơn này chưa được cộng lại vào tồn.
        $reserved = $this->outstandingStock($order)->groupBy('warehouse_id');

        return $warehouses->where('is_active', true)->filter(function ($warehouse) use ($required, $stock, $reserved) {
            $onHand = $stock->get($warehouse->id, collect())->pluck('quantity', 'product_variant_id');
            $deducted = $reserved->get($warehouse->id, collect())->pluck('quantity', 'product_variant_id');

            return $required->every(fn ($qty, $id) => (int) $onHand->get($id, 0) + abs((int) $deducted->get($id, 0)) >= $qty
            );
        })->pluck('id')->all();
    }

    /**
     * Trừ kho khi chuyển đơn sang đang giao. Idempotent qua các biến động kho.
     */
    public function deduct(Order $order, int $warehouseId): void
    {
        DB::transaction(function () use ($order, $warehouseId) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $locked->load('items');
            if ($locked->items->isEmpty() || $locked->items->contains(fn ($line) => ! $line->variant_id || $line->quantity < 1)) {
                throw ValidationException::withMessages(['warehouse_id' => 'Đơn thiếu biến thể hoặc số lượng không hợp lệ.']);
            }
            $outstanding = $this->outstandingStock($locked);
            $this->lockWarehouses([...$outstanding->pluck('warehouse_id'), $warehouseId]);
            $variants = $this->lockVariants($locked->items->pluck('variant_id'), 'warehouse_id');
            foreach ($locked->items as $line) {
                $variant = $variants->get($line->variant_id);
                if ($variant->product_id != $line->product_id) {
                    throw ValidationException::withMessages(['warehouse_id' => 'Biến thể không thuộc sản phẩm trong đơn.']);
                }
                $line->setRelation('variant', $variant);
            }
            $order->setRelation('items', $locked->items);
            if ($outstanding->isNotEmpty()) {
                try {
                    $this->verifiedShipment($locked);
                } catch (\DomainException $e) {
                    throw ValidationException::withMessages(['warehouse_id' => $e->getMessage()]);
                }
                if ($outstanding->every(fn ($row) => $row->warehouse_id == $warehouseId)) {
                    return;
                }
                $this->restock($locked, $outstanding, true);
            }
            $this->exportItems($locked, $warehouseId);
        }, 3);
    }

    private function exportItems(Order $order, int $warehouseId): void
    {
        foreach ($order->items as $item) {
            $inventory = $this->balance($warehouseId, $item->variant_id);
            $stockBefore = (int) $inventory->quantity;
            $qty = (int) $item->quantity;

            if ($qty > $stockBefore) {
                throw ValidationException::withMessages([
                    'warehouse_id' => "Sản phẩm '{$item->product_name}' không đủ tồn kho tại kho đã chọn. "
                        ."Cần {$qty}, chỉ còn {$stockBefore}.",
                ]);
            }

            $stockAfter = $stockBefore - $qty;
            $inventory->update(['quantity' => $stockAfter]);

            $this->syncVariantStock($item->variant_id);

            StockMovement::create([
                'warehouse_id' => $warehouseId,
                'product_variant_id' => $item->variant_id,
                'type' => 'out',
                'quantity' => -$qty,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reference_type' => 'order',
                'reference_id' => $order->id,
                'note' => "Trừ kho khi chuyển đơn {$order->order_number} sang đang giao",
                'created_by_admin_id' => Admin::record(Auth::id()),
            ]);
        }
    }

    /**
     * Hoàn kho khi hủy đơn. Idempotent qua movement type='return'.
     */
    public function restore(Order $order, bool $byAdmin = false): void
    {
        DB::transaction(function () use ($order, $byAdmin) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($this->hasUnreturnedOrderStock($locked)) {
                $this->restock($locked, $this->verifiedShipment($locked), $byAdmin);
            }
        }, 3);
    }

    public function restoreShipment(Order $order): void
    {
        try {
            DB::transaction(function () use ($order) {
                $locked = Order::lockForUpdate()->findOrFail($order->id);
                $this->restock($locked, $this->verifiedShipment($locked), true);
            }, 3);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['returned_to_stock' => $e->getMessage()]);
        }
    }

    public function hasUnreturnedOrderStock(Order $order): bool
    {
        return $this->activeDeductionWarehouseIds($order)->isNotEmpty();
    }

    private function outstandingStock(Order $order): Collection
    {
        return StockMovement::query()
            ->selectRaw('warehouse_id, product_variant_id, SUM(quantity) as quantity')
            ->where(function ($q) use ($order) {
                $q->where(fn ($q) => $q->where('reference_type', 'order')->where('reference_id', $order->id))
                    ->orWhere(fn ($q) => $q->where('reference_type', 'return')->where('type', 'return')
                        ->whereIn('reference_id', ReturnRequest::select('id')->where('order_id', $order->id)));
            })
            ->whereIn('type', ['out', 'return'])
            ->groupBy('warehouse_id', 'product_variant_id')
            ->havingRaw('SUM(quantity) < 0')
            ->get();

    }

    public function restoreReturnedOrder(Order $order, ReturnRequest $returnRequest): void
    {
        DB::transaction(function () use ($order, $returnRequest) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($returnRequest->order_id != $order->id) {
                throw new \DomainException('Yêu cầu trả hàng không thuộc đơn này.');
            }
            if (StockMovement::query()
                ->where('reference_type', 'return')
                ->where('reference_id', $returnRequest->id)
                ->where('type', 'return')
                ->exists()
            ) {
                return;
            }

            $this->restock($order, $this->verifiedShipment($order), true, $returnRequest);
        }, 3);
    }

    private function verifiedShipment(Order $order): Collection
    {
        $order->loadMissing('items');
        if ($order->items->isEmpty() || $order->items->contains(fn ($item) => ! $item->variant_id)) {
            throw new \DomainException('Không thể nhập hàng hoàn vì đơn có sản phẩm chưa được quản lý theo biến thể.');
        }

        $expectedQuantities = $order->items
            ->groupBy('variant_id')
            ->map(fn ($items) => (int) $items->sum('quantity'));

        $movements = $this->outstandingStock($order);
        $deductedQuantities = $movements
            ->groupBy(fn ($m) => (int) $m->product_variant_id)
            ->map(fn ($variantMovements) => (int) abs($variantMovements->sum('quantity')));

        if ($deductedQuantities->count() !== $expectedQuantities->count()) {
            throw new \DomainException('Không thể nhập hàng hoàn vì lịch sử xuất kho không khớp với sản phẩm trong đơn.');
        }

        foreach ($expectedQuantities as $variantId => $quantity) {
            if ((int) ($deductedQuantities[$variantId] ?? 0) !== $quantity) {
                throw new \DomainException('Không thể nhập hàng hoàn vì lịch sử xuất kho không khớp với sản phẩm trong đơn.');
            }
        }

        return $movements;
    }

    private function restock(Order $order, Collection $movements, bool $byAdmin, ?ReturnRequest $returnRequest = null): void
    {
        $this->lockWarehouses($movements->pluck('warehouse_id')->all());
        $this->lockVariants($movements->pluck('product_variant_id'), 'returned_to_stock', true);
        foreach ($movements as $movement) {
            if (! $movement->warehouse_id) {
                throw new \DomainException('Không thể hoàn kho vì kho đã xuất sản phẩm không còn tồn tại.');
            }

            $inventory = Inventory::query()
                ->where('warehouse_id', $movement->warehouse_id)
                ->where('product_variant_id', $movement->product_variant_id)
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                throw new \DomainException('Không tìm thấy tồn kho của kho đã xuất sản phẩm.');
            }

            $stockBefore = (int) $inventory->quantity;
            $quantity = abs((int) $movement->quantity);
            if ($stockBefore < 0 || $stockBefore + $quantity > 2147483647) {
                throw new \DomainException('Tồn kho bất thường, cần đối soát trước khi nhập lại.');
            }
            $stockAfter = $stockBefore + $quantity;

            $inventory->update(['quantity' => $stockAfter]);
            $this->syncVariantStock((int) $movement->product_variant_id);

            StockMovement::create([
                'warehouse_id' => $movement->warehouse_id,
                'product_variant_id' => $movement->product_variant_id,
                'type' => 'return',
                'quantity' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reference_type' => $returnRequest ? 'return' : 'order',
                'reference_id' => $returnRequest?->id ?? $order->id,
                'note' => $returnRequest ? "Nhập lại kho do hoàn đơn {$order->order_number}" : "Hoàn kho do hủy đơn {$order->order_number}",
                'created_by_user_id' => $byAdmin ? null : Auth::id(),
                'created_by_admin_id' => $byAdmin ? Admin::record(Auth::id()) : null,
            ]);
        }
    }

    /**
     * Nhập, xuất hoặc điều chỉnh tồn kho thủ công.
     */
    public function adjust(
        int $warehouseId,
        int $variantId,
        string $type,
        int $quantity,
        ?string $note = null,
    ): void {
        DB::transaction(function () use ($warehouseId, $variantId, $type, $quantity, $note): void {
            $variant = ProductVariant::query()
                ->whereKey($variantId)
                ->whereHas('product')
                ->lockForUpdate()
                ->first();

            if (! $variant) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Sản phẩm đã bị xóa hoặc không còn khả dụng.',
                ]);
            }

            $warehouse = Warehouse::query()
                ->whereKey($warehouseId)
                ->lockForUpdate()
                ->firstOrFail();

            $inventory = Inventory::firstOrCreate(
                [
                    'warehouse_id' => $warehouse->id,
                    'product_variant_id' => $variantId,
                ],
                ['quantity' => 0, 'low_stock_threshold' => 5]
            );
            $inventory = Inventory::query()
                ->whereKey($inventory->id)
                ->lockForUpdate()
                ->firstOrFail();

            $stockBefore = (int) $inventory->quantity;
            $variantStockBefore = (int) $variant->stock;

            if ($type === 'out' && $quantity > $stockBefore) {
                throw ValidationException::withMessages([
                    'quantity' => "Không thể xuất {$quantity} - tồn kho hiện tại chỉ còn {$stockBefore}.",
                ]);
            }

            if (! in_array($type, ['in', 'out', 'adjust'], true)) {
                throw ValidationException::withMessages([
                    'type' => 'Loại điều chỉnh không hợp lệ.',
                ]);
            }

            if ($quantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Số lượng điều chỉnh không thể âm.',
                ]);
            }

            $stockAfter = match ($type) {
                'in' => $stockBefore + $quantity,
                'out' => $stockBefore - $quantity,
                'adjust' => $quantity,
            };

            $inventory->update(['quantity' => $stockAfter]);
            $newVariantStock = (int) Inventory::query()
                ->where('product_variant_id', $variant->id)
                ->sum('quantity');
            $variant->update(['stock' => $newVariantStock]);

            if ($variantStockBefore === 0 && $newVariantStock > 0) {
                DB::afterCommit(function () use ($variantId): void {
                    $this->notifyStockAlerts($variantId);
                });
            }

            StockMovement::create([
                'warehouse_id' => $warehouse->id,
                'product_variant_id' => $variant->id,
                'type' => $type,
                'quantity' => $stockAfter - $stockBefore,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reference_type' => 'manual',
                'reference_id' => null,
                'note' => $note,
                'created_by_admin_id' => Admin::record(Auth::id()),
            ]);
        });
    }

    // Global order: document, warehouses by ID, variants by ID, inventory rows.
    private function lockWarehouses(array $ids): void
    {
        $rows = Warehouse::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
        if ($rows->count() !== count(array_unique($ids)) || $rows->contains(fn ($row) => ! $row->is_active)) {
            throw ValidationException::withMessages(['warehouse_id' => 'Kho đã chọn không tồn tại hoặc đã ngừng hoạt động.']);
        }
    }

    private function lockVariants(Collection $ids, string $field, bool $includeDeleted = false): Collection
    {
        $rows = ProductVariant::withTrashed($includeDeleted)->whereKey($ids->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($rows->count() !== $ids->unique()->count() || (! $includeDeleted && $rows->load('product')->contains(fn ($v) => ! $v->product))) {
            throw ValidationException::withMessages([$field => 'Sản phẩm hoặc biến thể đã bị xóa hoặc không còn khả dụng.']);
        }

        return $rows;
    }

    private function balance(int $warehouseId, int $variantId): Inventory
    {
        $key = ['warehouse_id' => $warehouseId, 'product_variant_id' => $variantId];

        return Inventory::where($key)->lockForUpdate()->first() ?? Inventory::create($key + ['quantity' => 0]);
    }

    // A locking read also sees commits made after a MySQL REPEATABLE READ snapshot.
    private function totalStock(int $variantId): int
    {
        $rows = Inventory::where('product_variant_id', $variantId)->orderBy('warehouse_id')->lockForUpdate()->get(['quantity']);
        if ($rows->contains(fn ($row) => $row->quantity < 0) || $rows->sum('quantity') > 2147483647) {
            throw ValidationException::withMessages(['quantity' => 'Tồn kho bất thường, cần đối soát trước khi tiếp tục.']);
        }

        return (int) $rows->sum('quantity');
    }

    private function syncVariantStock(int $variantId, bool $queue = false): void
    {
        $variant = ProductVariant::withTrashed()->lockForUpdate()->findOrFail($variantId);
        $sum = $this->totalStock($variantId);
        if (! $variant->stock && $sum > 0) {
            DB::afterCommit(fn () => $this->notifyStockAlerts($variantId, $queue));
        }
        $variant->update(['stock' => $sum]);
    }

    /**
     * Gửi mail cho các subscriber của variant này (hoặc của product, không chỉ định variant).
     * Chỉ gửi cho những subscriber chưa được notify (notified_at IS NULL).
     */
    public function notifyStockAlerts(int $variantId, bool $queue = false): void
    {
        $variant = ProductVariant::with('product')->find($variantId);
        if (! $variant || ! $variant->product || $variant->stock < 1) {
            return;
        }

        $alerts = StockAlert::query()
            ->whereNull('notified_at')
            ->where(function ($q) use ($variant) {
                $q->where('variant_id', $variant->id)
                    ->orWhere(function ($sub) use ($variant) {
                        $sub->whereNull('variant_id')
                            ->where('product_id', $variant->product_id);
                    });
            })
            ->get();

        foreach ($alerts as $alert) {
            try {
                $mail = Mail::to($alert->email);
                if ($queue) {
                    $mail->queue(new StockAvailableMail($variant));
                } else {
                    $mail->send(new StockAvailableMail($variant));
                }
                $alert->update(['notified_at' => now()]);
            } catch (\Throwable $e) {
                Log::error('Gửi mail stock alert thất bại', [
                    'alert_id' => $alert->id,
                    'email' => $alert->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function activeDeductionWarehouseIds(Order $order): Collection
    {
        return $this->outstandingStock($order)
            ->pluck('warehouse_id')
            ->unique()
            ->values();
    }

    /**
     * Cộng tồn kho từ phiếu nhập đã confirm.
     * PHẢI gọi bên trong DB::transaction của ImportReceiptService::confirm(),
     * vì lockForUpdate chỉ có hiệu lực khi có transaction bao ngoài.
     */
    public function receive(ImportReceipt $receipt): void
    {
        $receipt->loadMissing('details');

        foreach ($receipt->details as $detail) {
            $this->applyInbound(
                warehouseId: (int) $receipt->warehouse_id,
                variantId: (int) $detail->product_variant_id,
                quantity: (int) $detail->quantity,
                unitCost: (int) $detail->unit_cost,
                referenceType: 'import_receipt',
                referenceId: (int) $receipt->id,
                note: "Nhập kho theo phiếu {$receipt->code}",
                userId: $receipt->confirmed_by ? (int) $receipt->confirmed_by : null,
            );
        }
    }

    /**
     * Cộng tồn kho cho 1 dòng. Lock variant trước để tránh deadlock với các
     * luồng khác (đặt variant là resource trung tâm).
     */
    private function applyInbound(
        int $warehouseId,
        int $variantId,
        int $quantity,
        int $unitCost,
        string $referenceType,
        int $referenceId,
        string $note,
        ?int $userId,
    ): void {
        if ($quantity <= 0) {
            return;
        }

        // 1) Lock variant
        $variant = ProductVariant::query()
            ->whereKey($variantId)
            ->lockForUpdate()
            ->firstOrFail();

        $oldStock = (int) $variant->stock;
        $oldCost = (float) ($variant->cost_price ?? 0);

        // 2) Đảm bảo row inventories tồn tại rồi lock nó
        DB::table('inventories')->insertOrIgnore([
            'warehouse_id' => $warehouseId,
            'product_variant_id' => $variantId,
            'quantity' => 0,
            'low_stock_threshold' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $inventory = Inventory::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_variant_id', $variantId)
            ->lockForUpdate()
            ->firstOrFail();

        // Lấy tồn TRƯỚC khi cộng, phải lấy ở đây, trước khi save
        $stockBefore = (int) $inventory->quantity;
        $stockAfter = $stockBefore + $quantity;
        $inventory->quantity = $stockBefore + $quantity;
        $inventory->save();

        // 3) Đồng bộ variant.stock = tổng tồn trên tất cả kho
        $totalStock = (int) Inventory::where('product_variant_id', $variantId)->sum('quantity');

        // 4) Giá vốn bình quân gia quyền (theo tồn cũ của variant trước khi cộng)
        $totalQty = $oldStock + $quantity;
        $weightedCost = $totalQty > 0
            ? round(($oldStock * $oldCost + $quantity * $unitCost) / $totalQty, 2)
            : $unitCost;

        $variant->stock = $totalStock;
        $variant->cost_price = $weightedCost;
        $variant->save();

        // 5) Ghi stock movement (audit trail)
        StockMovement::create([
            'warehouse_id' => $warehouseId,
            'product_variant_id' => $variantId,
            'type' => 'in',
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'note' => $note.' — '.$quantity.' × '.number_format($unitCost, 0, ',', '.').'đ',
            'created_by_admin_id' => Admin::record($userId),
        ]);

        if ($oldStock === 0 && $totalStock > 0) {
            DB::afterCommit(fn () => $this->notifyStockAlerts($variantId, queue: true));
        }
    }
}
