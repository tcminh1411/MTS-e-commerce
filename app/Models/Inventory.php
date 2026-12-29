<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Inventory extends Model
{
    protected $fillable = [
        'warehouse_id',
        'product_variant_id',
        'quantity',
        'low_stock_threshold',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'low_stock_threshold' => 'integer',
    ];

    public function scopeWithReservedQuantity(Builder $query): void
    {
        $query->addSelect(['reserved_quantity' => DB::table('stock_reservations')
            ->selectRaw('COALESCE(SUM(quantity), 0)')
            ->whereColumn('warehouse_id', 'inventories.warehouse_id')
            ->whereColumn('product_variant_id', 'inventories.product_variant_id')
            ->where('status', 'held')]);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->quantity <= $this->low_stock_threshold;
    }
}
