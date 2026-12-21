<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Hồ sơ nghiệp vụ, không phải nguồn cấp quyền truy cập. */
class Admin extends Model
{
    public const ROLES = ['admin', 'staff', 'warehouse', 'sales', 'catalog'];

    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $fillable = ['user_id', 'employee_code'];

    // Chỉ gọi trong luồng quản trị đã được kiểm tra quyền hoặc khi gán vai trò.
    public static function record(?int $userId): ?int
    {
        if ($userId === null) {
            return null;
        }

        return static::firstOrCreate(
            ['user_id' => $userId],
            ['employee_code' => 'NV-'.$userId],
        )->getKey();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'processed_by_admin_id');
    }

    public function returnsHandled(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'processed_by_admin_id');
    }

    public function receiptsCreated(): HasMany
    {
        return $this->hasMany(ImportReceipt::class, 'created_by');
    }

    public function receiptsConfirmed(): HasMany
    {
        return $this->hasMany(ImportReceipt::class, 'confirmed_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'created_by');
    }

    public function moderatedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'moderated_by_admin_id');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by_admin_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'created_by_admin_id');
    }
}
