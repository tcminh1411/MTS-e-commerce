<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPES = [
        'in' => 'Nhập kho',
        'out' => 'Xuất kho',
        'return' => 'Hoàn kho',
        'adjust' => 'Điều chỉnh',
    ];

    public const REFERENCE_TYPES = [
        'manual' => 'Thủ công',
        'order' => 'Đơn hàng',
        'return' => 'Trả hàng',
        'import_receipt' => 'Phiếu nhập kho',
    ];

    protected $fillable = [
        'request_id',
        'cost_before',
        'cost_after',
        'variant_stock_before',
        'created_by_admin_id',
        'warehouse_id',
        'product_variant_id',
        'type',
        'quantity',
        'stock_before',
        'stock_after',
        'reference_type',
        'reference_id',
        'note',
        'created_by_user_id',
    ];

    protected $casts = [
        'cost_before' => 'decimal:2',
        'cost_after' => 'decimal:2',
        'variant_stock_before' => 'integer',
        'quantity' => 'integer',
        'stock_before' => 'integer',
        'stock_after' => 'integer',
    ];

    public function matchesReceipt(int $warehouseId, int $quantity, int $total, ?string $cost): bool
    {
        return $this->warehouse_id == $warehouseId && $this->type === 'in'
            && $this->quantity === $quantity && $this->stock_after - $this->stock_before === $quantity
            && $this->variant_stock_before !== null && $this->variant_stock_before + $quantity === $total
            && $this->cost_after !== null && $this->cost_after === $cost;
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id', 'user_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    // Giữ quan hệ hiển thị tên người thực hiện cho cả dữ liệu cũ và mới.
    public function getActorUserIdAttribute(): ?int
    {
        return $this->created_by_admin_id ?? $this->created_by_user_id;
    }

    protected static function booted(): void
    {
        static::saving(function (self $row): void {
            if ($row->created_by_admin_id !== null && $row->created_by_user_id !== null) {
                throw new \LogicException('Mỗi dòng chỉ có một người thực hiện.');
            }
        });
    }
}
