<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StockReservationService
{
    public function lockWarehouses(): Collection
    {
        // Match the warehouse → variant → balance lock order used for stock movements.
        return Warehouse::orderBy('id')->sharedLock()->get(['id', 'is_active']);
    }

    // OrderService holds the variant locks in ascending ID order until checkout commits.
    public function reserve(Order $order, Collection $items, Collection $warehouses): void
    {
        $required = $items->groupBy('variant_id')->map(fn ($lines) => (int) $lines->sum('quantity'))->sortKeys();
        $warehouse = $this->chooseWarehouse($required, $warehouses);

        foreach ($required as $id => $quantity) {
            $updated = ProductVariant::whereKey($id)
                ->whereRaw('stock >= reserved_stock + ?', [$quantity])
                ->increment('reserved_stock', $quantity);
            if (! $updated) {
                throw new RuntimeException('Tồn kho khả dụng không đủ. Vui lòng kiểm tra lại giỏ hàng.');
            }

            DB::table('stock_reservations')->insert([
                'order_id' => $order->id, 'product_variant_id' => $id,
                'warehouse_id' => $warehouse, 'quantity' => $quantity,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function chooseWarehouse(Collection $required, Collection $warehouses): ?int
    {
        $balances = Inventory::whereIn('product_variant_id', $required->keys())
            ->orderBy('product_variant_id')->orderBy('warehouse_id')->lockForUpdate()->get();
        // Catalogs without warehouse setup still use the variant balance.
        if ($balances->isEmpty() && $warehouses->isEmpty()) {
            return null;
        }

        $active = $warehouses->where('is_active', true)->pluck('id');
        $held = $this->heldByWarehouse($required->keys(), lock: true);
        $byWarehouse = $balances->groupBy('warehouse_id');
        foreach ($active as $id) {
            $stock = $byWarehouse->get($id, collect())->pluck('quantity', 'product_variant_id');
            if ($required->every(fn ($qty, $variant) => ($stock[$variant] ?? 0) >= $qty + ($held[$id][$variant] ?? 0))) {
                return $id;
            }
        }

        throw new RuntimeException('Không có kho nào đủ hàng cho toàn bộ đơn. Vui lòng kiểm tra lại giỏ hàng.');
    }

    public function heldByWarehouse(Collection $variantIds, ?int $exceptOrder = null, bool $lock = false): array
    {
        $rows = DB::table('stock_reservations')->whereIn('product_variant_id', $variantIds)
            ->where('status', 'held')->whereNotNull('warehouse_id')
            ->when($exceptOrder, fn ($q) => $q->where('order_id', '!=', $exceptOrder))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->get(['warehouse_id', 'product_variant_id', 'quantity']);
        $held = [];
        foreach ($rows as $row) {
            $held[$row->warehouse_id][$row->product_variant_id] = ($held[$row->warehouse_id][$row->product_variant_id] ?? 0) + $row->quantity;
        }

        return $held;
    }

    // Both callers already hold the order lock inside the status transition transaction.
    public function release(Order $order): void
    {
        $this->close($order, false);
    }

    public function consume(Order $order): void
    {
        $this->close($order, true);
    }

    private function close(Order $order, bool $shipping): void
    {
        // Lock variants before reservations, as in checkout. Use current reads even
        // when an outer transaction took a snapshot before the order was locked.
        $items = $order->items()->lockForUpdate()->get(['variant_id', 'quantity']);
        $variants = ProductVariant::withTrashed()->whereKey($items->pluck('variant_id')->filter()->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $rows = DB::table('stock_reservations')->where('order_id', $order->id)
            ->where('status', 'held')->orderBy('product_variant_id')->lockForUpdate()->get();
        if ($rows->isEmpty()) {
            return; // Older orders and repeated transitions have no active holds.
        }

        if ($shipping) {
            $required = $items->groupBy('variant_id')->map(fn ($lines) => (int) $lines->sum('quantity'));
            if ($required->count() !== $rows->count() || $rows->contains(fn ($row) => $required->get($row->product_variant_id) !== (int) $row->quantity)) {
                throw ValidationException::withMessages(['warehouse_id' => 'Hàng đã giữ không khớp với đơn. Vui lòng đối soát.']);
            }
        }

        foreach ($rows as $row) {
            $variant = $variants->get($row->product_variant_id);
            if (! $variant || $variant->reserved_stock < $row->quantity) {
                throw ValidationException::withMessages(['quantity' => "Lệch số lượng giữ hàng cho biến thể #{$row->product_variant_id}. Vui lòng đối soát."]);
            }

            $notify = ! $shipping && $variant->available_stock === 0;
            $variant->decrement('reserved_stock', $row->quantity);
            if ($notify) {
                DB::afterCommit(fn () => app(InventoryService::class)->notifyStockAlerts($variant->id, true));
            }
        }

        DB::table('stock_reservations')->whereIn('id', $rows->pluck('id'))
            ->update(['status' => $shipping ? 'consumed' : 'released', 'updated_at' => now()]);
    }
}
