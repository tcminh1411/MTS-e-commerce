<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Warehouse extends Model
{
    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(ImportReceipt::class);
    }

    public function hasReservations(bool $activeOnly = false): bool
    {
        return DB::table('stock_reservations')->where('warehouse_id', $this->id)
            ->when($activeOnly, fn ($q) => $q->where('status', 'held'))->exists();
    }

    public function canDeactivate(): bool
    {
        if ($this->inventories()->where('quantity', '!=', 0)->exists()
            || $this->hasReservations(activeOnly: true)
            || $this->receipts()->where('status', ImportReceipt::STATUS_DRAFT)->exists()) {
            return false;
        }

        return ! $this->movements()->where('reference_type', 'order')
            ->whereIn('reference_id', Order::select('id')->whereIn('status', ['pending', 'confirmed', 'shipping'])
                ->orWhereHas('returnRequest', fn ($q) => $q->whereIn('status', ['pending', 'approved'])))
            ->selectRaw('reference_id, product_variant_id')
            ->groupBy('reference_id', 'product_variant_id')->havingRaw('SUM(quantity)<0')->exists();
    }

    public function variants()
    {
        return $this->hasManyThrough(
            ProductVariant::class,
            Inventory::class,
            'warehouse_id',
            'id',
            'id',
            'product_variant_id'
        );
    }
}
