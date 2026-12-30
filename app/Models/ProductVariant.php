<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'name',
        'price',
        'sale_price',
        'cost_price',
        'weight_gram',
        'image_url',
        'is_default',
        'stock',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'is_default' => 'boolean',
        'stock' => 'integer',
        'reserved_stock' => 'integer',
    ];

    public function getAvailableStockAttribute(): int
    {
        return max(0, $this->stock - $this->reserved_stock);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function balances(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function receiptLines(): HasMany
    {
        return $this->hasMany(ImportReceiptDetail::class);
    }

    public function scopeInUse(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('stock', '!=', 0)
            ->orWhereHas('balances', fn ($q) => $q->where('quantity', '!=', 0))
            ->orWhereHas('receiptLines.receipt', fn ($q) => $q->where('status', 'draft'))
            ->orWhereHas('orderItems.order', fn ($q) => $q->whereIn('status', ['pending', 'confirmed', 'shipping'])
                ->orWhereHas('returnRequest', fn ($q) => $q->whereIn('status', ['pending', 'approved']))));
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'variant_id');
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(
            AttributeValue::class,
            'variant_attribute_values',
            'variant_id',
            'attribute_value_id'
        );
    }

    public function getFinalPriceAttribute(): float
    {
        // VND order lines store whole units. Round once, before multiplying by quantity.
        return round((float) ($this->sale_price ?? $this->price));
    }

    public function getIsOnSaleAttribute(): bool
    {
        return $this->sale_price !== null && $this->sale_price < $this->price;
    }

    public function getDisplayNameAttribute(): string
    {
        $attrs = $this->relationLoaded('attributeValues')
            ? $this->attributeValues->pluck('value')->implode(' / ')
            : '';

        return $attrs ?: $this->name;
    }
}
