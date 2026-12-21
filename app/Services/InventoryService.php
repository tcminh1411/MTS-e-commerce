<?php

namespace App\Services;

use App\Models\Admin;
use App\Mail\StockAvailableMail;
use App\Models\ImportReceipt;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;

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
        $reserved = StockMovement::query()
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->whereIn('type', ['out', 'return'])
            ->selectRaw('warehouse_id, product_variant_id, SUM(quantity) as net_quantity')
            ->groupBy('warehouse_id', 'product_variant_id')
            ->havingRaw('SUM(quantity) < 0')
            ->get()
            ->groupBy('warehouse_id');

        return $warehouses->filter(function ($warehouse) use ($required, $stock, $reserved) {
            $onHand = $stock->get($warehouse->id, collect())->pluck('quantity', 'product_variant_id');
            $deducted = $reserved->get($warehouse->id, collect())->pluck('net_quantity', 'product_variant_id');

            return $required->every(fn ($qty, $id) =>
                (int) $onHand->get($id, 0) + abs((int) $deducted->get($id, 0)) >= $qty
            );
        })->pluck('id')->all();
    }

    /**
     * Trừ kho khi chuyển đơn sang đang giao. Idempotent qua các biến động kho.
     */
    public function deduct(Order $order, int $warehouseId): void
    {
        $warehouse = Warehouse::query()
            ->whereKey($warehouseId)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if (! $warehouse) {
            throw ValidationException::withMessages([
                'warehouse_id' => 'Kho đã chọn không còn hoạt động.',
            ]);
        }

        $activeWarehouseIds = $this->activeDeductionWarehouseIds($order);
        if ($activeWarehouseIds->count() === 1 && (int) $activeWarehouseIds->first() === $warehouse->id) {
            return;
        }
        if ($activeWarehouseIds->isNotEmpty()) {
            $this->restore($order, byAdmin: true);
        }

        $order->loadMissing('items.variant');

        foreach ($order->items as $item) {
            if (! $item->variant_id || ! $item->variant) {
                throw ValidationException::withMessages([
                    'warehouse_id' => "Không thể giao '{$item->product_name}': đơn hàng chưa liên kết sản phẩm với biến thể hợp lệ để quản lý tồn kho.",
                ]);
            }

            $inventory = Inventory::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('product_variant_id', $item->variant_id)
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                $inventory = Inventory::firstOrCreate(
                    [
                        'warehouse_id' => $warehouse->id,
                        'product_variant_id' => $item->variant_id,
                    ],
                    ['quantity' => 0, 'low_stock_threshold' => 5]
                );
                $inventory = Inventory::query()
                    ->whereKey($inventory->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $stockBefore = (int) $inventory->quantity;
            $qty = (int) $item->quantity;

            if ($qty > $stockBefore) {
                throw ValidationException::withMessages([
                    'warehouse_id' => "Sản phẩm '{$item->product_name}' không đủ tồn kho tại kho đã chọn. "
                        . "Cần {$qty}, chỉ còn {$stockBefore}.",
                ]);
            }

            $stockAfter = $stockBefore - $qty;
            $inventory->update(['quantity' => $stockAfter]);

            $this->syncVariantStock($item->variant_id);

            StockMovement::create([
                'warehouse_id' => $warehouse->id,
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
        $movements = StockMovement::query()
            ->selectRaw('warehouse_id, product_variant_id, SUM(quantity) as quantity')
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->whereIn('type', ['out', 'return'])
            ->groupBy('warehouse_id', 'product_variant_id')
            ->havingRaw('SUM(quantity) < 0')
            ->get();

        foreach ($movements as $movement) {
            if (! $movement->warehouse_id) {
                throw new RuntimeException('Không thể hoàn kho vì kho đã xuất sản phẩm không còn tồn tại.');
            }

            $inventory = Inventory::query()
                ->where('warehouse_id', $movement->warehouse_id)
                ->where('product_variant_id', $movement->product_variant_id)
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                throw new RuntimeException('Không tìm thấy tồn kho của kho đã xuất sản phẩm.');
            }

            $stockBefore = (int) $inventory->quantity;
            $quantity = abs((int) $movement->quantity);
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
                'reference_type' => 'order',
                'reference_id' => $order->id,
                'note' => "Hoàn kho do hủy đơn {$order->order_number}",
                'created_by_user_id' => $byAdmin ? null : Auth::id(),
                'created_by_admin_id' => $byAdmin ? Admin::record(Auth::id()) : null,
            ]);
        }
    }

    public function restoreReturnedOrder(Order $order, ReturnRequest $returnRequest): void
    {
        if (StockMovement::query()
            ->where('reference_type', 'return')
            ->where('reference_id', $returnRequest->id)
            ->where('type', 'return')
            ->exists()
        ) {
            return;
        }

        $order->loadMissing('items');
        if ($order->items->isEmpty() || $order->items->contains(fn($item) => ! $item->variant_id)) {
            throw new RuntimeException('Không thể nhập hàng hoàn vì đơn có sản phẩm chưa được quản lý theo biến thể.');
        }

        $expectedQuantities = $order->items
            ->groupBy('variant_id')
            ->map(fn($items) => (int) $items->sum('quantity'));

        $movements = StockMovement::query()
            ->selectRaw('warehouse_id, product_variant_id, SUM(quantity) as quantity')
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->whereIn('type', ['out', 'return'])
            ->groupBy('warehouse_id', 'product_variant_id')
            ->havingRaw('SUM(quantity) < 0')
            ->get();

        $deductedQuantities = $movements
            ->groupBy(fn($m) => (int) $m->product_variant_id)
            ->map(fn($variantMovements) => (int) abs($variantMovements->sum('quantity')));

        if ($deductedQuantities->count() !== $expectedQuantities->count()) {
            throw new RuntimeException('Không thể nhập hàng hoàn vì lịch sử xuất kho không khớp với sản phẩm trong đơn.');
        }

        foreach ($expectedQuantities as $variantId => $quantity) {
            if ((int) ($deductedQuantities[$variantId] ?? 0) !== $quantity) {
                throw new RuntimeException('Không thể nhập hàng hoàn vì lịch sử xuất kho không khớp với sản phẩm trong đơn.');
            }
        }

        foreach ($movements as $movement) {
            if (! $movement->warehouse_id) {
                throw new RuntimeException('Không thể nhập hàng hoàn vì kho đã xuất sản phẩm không còn tồn tại.');
            }

            $inventory = Inventory::query()
                ->where('warehouse_id', $movement->warehouse_id)
                ->where('product_variant_id', $movement->product_variant_id)
                ->lockForUpdate()
                ->first();

            if (! $inventory) {
                throw new RuntimeException('Không tìm thấy tồn kho của kho đã xuất sản phẩm.');
            }

            $stockBefore = (int) $inventory->quantity;
            $quantity = abs((int) $movement->quantity);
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
                'reference_type' => 'return',
                'reference_id' => $returnRequest->id,
                'note' => "Nhập lại kho do hoàn đơn {$order->order_number}",
                'created_by_admin_id' => Admin::record(Auth::id()),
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

    /**
     * Recompute variant.stock = SUM(inventories.quantity).
     * Nếu stock chuyển từ 0 → >0, gửi email cho các subscriber (sau khi transaction commit).
     */
    private function syncVariantStock(int $variantId): void
    {
        $variant = ProductVariant::find($variantId);
        $stockBefore = $variant ? (int) $variant->stock : 0;

        $sum = (int) Inventory::where('product_variant_id', $variantId)->sum('quantity');
        ProductVariant::where('id', $variantId)->update(['stock' => $sum]);

        // 0 → >0: có hàng trở lại → gửi mail alert
        if ($stockBefore === 0 && $sum > 0) {
            // Chạy sau khi transaction commit để mail fail không rollback inventory
            DB::afterCommit(function () use ($variantId) {
                $this->notifyStockAlerts($variantId);
            });
        }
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
        return StockMovement::query()
            ->selectRaw('warehouse_id, product_variant_id')
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->whereIn('type', ['out', 'return'])
            ->groupBy('warehouse_id', 'product_variant_id')
            ->havingRaw('SUM(quantity) < 0')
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
            'note' => $note . ' — ' . $quantity . ' × ' . number_format($unitCost, 0, ',', '.') . 'đ',
            'created_by_admin_id' => Admin::record($userId),
        ]);

        if ($oldStock === 0 && $totalStock > 0) {
            DB::afterCommit(fn () => $this->notifyStockAlerts($variantId, queue: true));
        }
    }
}
