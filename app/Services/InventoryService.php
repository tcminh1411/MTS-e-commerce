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
    public function __construct(private StockReservationService $reservations) {}

    public function releaseReservation(Order $order): void
    {
        $this->reservations->release($order);
    }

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
        $outstanding = $this->outstandingStock($order);
        if ($outstanding->isNotEmpty()) {
            try {
                $this->verifiedShipment($order, $outstanding);
            } catch (\DomainException) {
                return [];
            }
        }
        $held = $this->reservations->heldByWarehouse($required->keys(), $order->id);
        $reserved = $outstanding->groupBy('warehouse_id');

        return $warehouses->where('is_active', true)->filter(function ($warehouse) use ($required, $stock, $reserved, $held) {
            $onHand = $stock->get($warehouse->id, collect())->pluck('quantity', 'product_variant_id');
            $deducted = $reserved->get($warehouse->id, collect())->pluck('quantity', 'product_variant_id');

            return $required->every(fn ($qty, $id) => (int) $onHand->get($id, 0) + abs((int) $deducted->get($id, 0)) >= $qty + ($held[$warehouse->id][$id] ?? 0)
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
            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['warehouse_id' => 'Không thể xuất kho cho đơn đã hủy.']);
            }
            $locked->load('items');
            if ($locked->items->isEmpty() || $locked->items->contains(fn ($line) => ! $line->variant_id || $line->quantity < 1)) {
                throw ValidationException::withMessages(['warehouse_id' => 'Đơn thiếu biến thể hoặc số lượng không hợp lệ.']);
            }
            $outstanding = $this->lockShipment($locked, $warehouseId);
            $variants = $this->lockVariants($locked->items->pluck('variant_id'), 'warehouse_id');
            foreach ($locked->items as $line) {
                $variant = $variants->get($line->variant_id);
                if ($variant->product_id != $line->product_id) {
                    throw ValidationException::withMessages(['warehouse_id' => 'Biến thể không thuộc sản phẩm trong đơn.']);
                }
                $line->setRelation('variant', $variant);
            }
            $this->reservations->consume($locked);
            $order->setRelation('items', $locked->items);
            if ($outstanding->isNotEmpty()) {
                try {
                    $this->verifiedShipment($locked, $outstanding);
                    if ($outstanding->every(fn ($row) => $row->warehouse_id == $warehouseId)) {
                        return;
                    }
                    $this->restock($locked, $outstanding, true);
                } catch (\DomainException $e) {
                    throw ValidationException::withMessages(['warehouse_id' => $e->getMessage()]);
                }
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
            $this->writeBalance($inventory, $stockAfter, 'warehouse_id');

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
            $movements = $this->lockShipment($locked);
            if ($movements->isNotEmpty()) {
                $this->restock($locked, $this->verifiedShipment($locked, $movements), $byAdmin);
            }
        }, 3);
    }

    public function restoreShipment(Order $order): void
    {
        try {
            DB::transaction(function () use ($order) {
                $locked = Order::lockForUpdate()->findOrFail($order->id);
                $this->restock($locked, $this->verifiedShipment($locked, $this->lockShipment($locked)), true);
            }, 3);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['returned_to_stock' => $e->getMessage()]);
        }
    }

    public function hasUnreturnedOrderStock(Order $order): bool
    {
        return $this->outstandingStock($order)->isNotEmpty();
    }

    private function lockShipment(Order $order, ?int $destination = null): Collection
    {
        // Acquire warehouse locks in order before locking movement gaps. Re-read the
        // ledger after waiting, even if the outer transaction has a stale snapshot.
        $ids = $this->outstandingStock($order)->pluck('warehouse_id');
        if ($destination !== null) {
            $ids->push($destination);
        }
        $this->lockWarehouses($ids->all());
        $current = $this->outstandingStock($order, lock: true);
        if ($current->pluck('warehouse_id')->diff($ids)->isNotEmpty()) {
            throw ValidationException::withMessages(['warehouse_id' => 'Kho xuất đã thay đổi. Vui lòng tải lại đơn hàng.']);
        }

        return $current;
    }

    private function outstandingStock(Order $order, bool $lock = false): Collection
    {
        return StockMovement::query()
            ->selectRaw("warehouse_id, product_variant_id, SUM(quantity) AS quantity,
                MAX(CASE WHEN stock_before + quantity <> stock_after OR stock_before < 0 OR stock_after < 0
                    OR (type='out' AND quantity>=0) OR (type='return' AND quantity<=0)
                    THEN 1 ELSE 0 END) AS inconsistent")
            ->where(function ($q) use ($order) {
                $q->where(fn ($q) => $q->where('reference_type', 'order')->where('reference_id', $order->id))
                    ->orWhere(fn ($q) => $q->where('reference_type', 'return')->where('type', 'return')
                        ->whereIn('reference_id', ReturnRequest::select('id')->where('order_id', $order->id)));
            })
            ->whereIn('type', ['out', 'return'])
            ->groupBy('warehouse_id', 'product_variant_id')
            // A retry may have opened its repeatable-read snapshot before the first shipment committed.
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()
            ->filter(fn ($row) => $row->quantity !== 0 || $row->inconsistent);
    }

    public function restoreReturnedOrder(Order $order, ReturnRequest $returnRequest): void
    {
        DB::transaction(function () use ($order, $returnRequest) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($returnRequest->order_id != $order->id) {
                throw new \DomainException('Yêu cầu trả hàng không thuộc đơn này.');
            }
            $movements = $this->lockShipment($order);
            if (StockMovement::query()
                ->where('reference_type', 'return')
                ->where('reference_id', $returnRequest->id)
                ->where('type', 'return')
                ->lockForUpdate()->exists()
            ) {
                return;
            }

            $this->restock($order, $this->verifiedShipment($order, $movements), true, $returnRequest);
        }, 3);
    }

    private function verifiedShipment(Order $order, ?Collection $movements = null): Collection
    {
        $order->loadMissing('items');
        if ($order->items->isEmpty() || $order->items->contains(fn ($item) => ! $item->variant_id)) {
            throw new \DomainException('Không thể nhập hàng hoàn vì đơn có sản phẩm chưa được quản lý theo biến thể.');
        }

        $expectedQuantities = $order->items
            ->groupBy('variant_id')
            ->map(fn ($items) => (int) $items->sum('quantity'));

        $movements ??= $this->outstandingStock($order);
        if ($movements->contains(fn ($row) => $row->quantity >= 0 || $row->inconsistent)) {
            throw new \DomainException('Lịch sử xuất và hoàn theo kho không hợp lệ. Vui lòng đối soát trước khi tiếp tục.');
        }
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
    public function adjustBatch(int $warehouseId, array $lines, string $type, string $note, string $requestId): void
    {
        if (trim($note) === '' || ! $lines || ! in_array($type, ['in', 'out', 'adjust'], true)) {
            throw ValidationException::withMessages(['note' => 'Vui lòng nhập lý do và chọn thao tác hợp lệ.']);
        }
        try {
            DB::transaction(function () use ($warehouseId, $lines, $type, $note, $requestId) {
                $this->lockWarehouses([$warehouseId]);
                $lines = collect($lines)->sortBy('id');
                $variants = $this->lockVariants($lines->pluck('id'), 'product_variant_id');
                if ($variants->count() !== $lines->count()) {
                    throw ValidationException::withMessages(['variants' => 'Không được chọn trùng biến thể.']);
                }
                if (StockMovement::where('request_id', $requestId)->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages(['request_id' => 'Yêu cầu này đã được xử lý. Vui lòng kiểm tra tồn kho.']);
                }
                // One unique key on the first movement protects the entire atomic batch.
                foreach ($lines as $line) {
                    $id = (int) $line['id'];
                    $qty = (int) $line['quantity'];
                    $inventory = $this->balance($warehouseId, $id);
                    $before = $inventory->quantity;
                    $after = match ($type) {
                        'in' => $before + $qty,
                        'out' => $before - $qty,
                        'adjust' => $qty,
                    };
                    if ($qty < 0 || ($type !== 'adjust' && ! $qty) || $after < 0 || $after > 2147483647 || $before < 0) {
                        throw ValidationException::withMessages(['quantity' => "Số lượng không hợp lệ cho {$variants[$id]->sku}. Tồn hiện tại: {$before}."]);
                    }
                    $this->writeBalance($inventory, $after, 'quantity');
                    $this->syncVariantStock($id);
                    StockMovement::create([
                        'warehouse_id' => $warehouseId, 'product_variant_id' => $id,
                        'type' => $type, 'quantity' => $after - $before,
                        'stock_before' => $before, 'stock_after' => $after,
                        'reference_type' => 'manual', 'request_id' => $requestId,
                        'note' => $note, 'created_by_admin_id' => Admin::record(Auth::id()),
                    ]);
                    $requestId = null;
                }
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if (! StockMovement::where('request_id', $requestId)->exists()) {
                throw $e;
            }
            throw ValidationException::withMessages(['request_id' => 'Mã yêu cầu đã được sử dụng.']);
        }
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

    private function writeBalance(Inventory $inventory, int $quantity, string $field): void
    {
        if ($quantity < $inventory->quantity) {
            $id = $inventory->product_variant_id;
            $held = $this->reservations->heldByWarehouse(collect([$id]), lock: true);
            if ($quantity < ($held[$inventory->warehouse_id][$id] ?? 0)) {
                throw ValidationException::withMessages([$field => 'Không thể giảm tồn kho vì hàng đang được giữ cho đơn khác.']);
            }
        }

        $inventory->update(['quantity' => $quantity]);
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
        if ($sum < $variant->reserved_stock) {
            throw ValidationException::withMessages(['quantity' => 'Tồn thực tế không thể thấp hơn số lượng đang giữ.']);
        }
        if (! $variant->available_stock && $sum > $variant->reserved_stock) {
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
        if ($variant?->status !== 'active' || $variant->product?->status !== 'active' || $variant->available_stock < 1) {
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
            // Two variants may become available together for a product-level subscription.
            if (! StockAlert::whereKey($alert->id)->whereNull('notified_at')->update(['notified_at' => now()])) {
                continue;
            }
            try {
                $mail = Mail::to($alert->email);
                if ($queue) {
                    $mail->queue(new StockAvailableMail($variant));
                } else {
                    $mail->send(new StockAvailableMail($variant));
                }
            } catch (\Throwable $e) {
                StockAlert::whereKey($alert->id)->update(['notified_at' => null]);
                Log::error('Gửi mail stock alert thất bại', [
                    'alert_id' => $alert->id,
                    'email' => $alert->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /** Called only within the locked receipt transition. */
    public function postReceipt(ImportReceipt $receipt, int $actor, bool $reverse): void
    {
        if (! DB::transactionLevel() || ($reverse ? ! $receipt->isCancelled() : ! $receipt->isCompleted())) {
            throw new \LogicException('Phiếu nhập chưa chuyển trạng thái trong giao dịch.');
        }
        $details = $receipt->details()->orderBy('product_variant_id')->lockForUpdate()->get();
        $ids = $details->pluck('product_variant_id');
        if ($details->isEmpty() || $ids->unique()->count() !== $ids->count()) {
            throw ValidationException::withMessages(['details' => 'Phiếu không có hàng hoặc trùng biến thể. Vui lòng đối soát.']);
        }
        $this->lockWarehouses([$receipt->warehouse_id]);
        $variants = $this->lockVariants($ids, 'details', $reverse);
        $history = StockMovement::where('reference_type', 'import_receipt')->where('reference_id', $receipt->id)
            ->lockForUpdate()->get();
        if ($history->count() !== ($reverse ? $details->count() : 0)) {
            throw ValidationException::withMessages(['details' => 'Lịch sử nhập kho không khớp với phiếu.']);
        }
        foreach ($details as $line) {
            $variant = $variants[$line->product_variant_id];
            $qty = $line->quantity;
            $before = $this->totalStock($variant->id);
            $balance = $this->balance($receipt->warehouse_id, $variant->id);
            $delta = $reverse ? -$qty : $qty;
            $after = $balance->quantity + $delta;
            if ($qty < 1 || $line->unit_cost < 0 || $after < 0 || $before + $delta > 2147483647) {
                throw ValidationException::withMessages(['details' => "Số lượng hoặc đơn giá không hợp lệ, hoặc không đủ tồn để hủy cho {$variant->sku}."]);
            }
            if ($reverse) {
                $original = $history->firstWhere('product_variant_id', $variant->id);
                if (! $original?->matchesReceipt($receipt->warehouse_id, $qty, $before, $variant->cost_price)) {
                    throw ValidationException::withMessages(['details' => "Không thể đảo chính xác tồn và giá vốn của {$variant->sku}. Vui lòng đối soát phiếu và các giao dịch phát sinh."]);
                }
                $cost = $original->cost_before;
            } else {
                // Keep the existing pre-tax unit cost convention.
                $cost = round(($before * (float) $variant->cost_price + $qty * $line->unit_cost) / ($before + $qty), 2);
            }
            $movement = [
                'warehouse_id' => $receipt->warehouse_id, 'product_variant_id' => $variant->id,
                'type' => $reverse ? 'out' : 'in', 'quantity' => $delta,
                'stock_before' => $balance->quantity, 'stock_after' => $after,
                'variant_stock_before' => $before, 'cost_before' => $variant->cost_price, 'cost_after' => $cost,
                'reference_type' => 'import_receipt', 'reference_id' => $receipt->id,
                'note' => ($reverse ? 'Đảo kho do hủy phiếu ' : 'Nhập kho theo phiếu ').$receipt->code,
                'created_by_admin_id' => $actor,
            ];
            $this->writeBalance($balance, $after, 'details');
            $variant->update(['cost_price' => $cost]);
            $this->syncVariantStock($variant->id, true);
            StockMovement::create($movement);
        }
    }
}
