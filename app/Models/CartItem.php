<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_id', 'variant_id', 'quantity', 'unit_price'];

    protected $casts = ['unit_price' => 'decimal:2'];

    public static function fromBuyNow(mixed $data): ?self
    {
        if (! is_array($data)) {
            return null;
        }

        $attributes = [];
        foreach (['product_id', 'variant_id', 'quantity'] as $field) {
            $value = $data[$field] ?? null;
            if ((! is_string($value) && ! is_int($value)) || ! filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                return null;
            }
            $attributes[$field] = (int) $value;
        }

        return new self($attributes);
    }

    public function checkoutError(): ?string
    {
        if ($this->variant_id === null) {
            return 'Sản phẩm trong giỏ chưa có biến thể để kiểm tra tồn kho. Vui lòng xóa và thêm lại sản phẩm.';
        }

        if ($this->product?->status !== 'active') {
            return 'Sản phẩm không còn khả dụng.';
        }

        if ($this->variant?->status !== 'active' || $this->variant->product_id !== $this->product->id) {
            return 'Phân loại không còn khả dụng.';
        }

        if ($this->quantity < 1 || $this->quantity > 99) {
            return 'Số lượng mỗi phân loại phải từ 1 đến 99.';
        }

        if ($this->variant->available_stock < $this->quantity) {
            return $this->variant->available_stock === 0
                ? 'Phân loại này đã hết hàng.'
                : 'Tồn kho không đủ cho số lượng đã chọn.';
        }

        return null;
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function getLineTotalAttribute(): float
    {
        return (float) $this->unit_price * $this->quantity;
    }
}
