<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Đại diện dữ liệu hình ảnh sản phẩm và các quan hệ liên quan. */
class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'variant_id',
        'attribute_value_id',
        'url',
        'alt',
        'sort_order',
        'is_primary',
    ];

    protected $casts = ['is_primary' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function attributeValue(): BelongsTo
    {
        return $this->belongsTo(AttributeValue::class);
    }

    public function getUrlAttribute(mixed $v): string
    {
        return str_starts_with((string) $v, 'http') ? $v : asset('storage/'.$v);
    }
}
