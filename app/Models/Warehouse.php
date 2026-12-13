<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Đại diện dữ liệu kho hàng và các quan hệ liên quan. */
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

    public function variants()
    {
        return $this->hasManyThrough(
            \App\Models\ProductVariant::class,
            \App\Models\Inventory::class,
            'warehouse_id',
            'id',
            'id',
            'product_variant_id'
        );
    }
}
