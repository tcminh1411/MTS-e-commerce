<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'order_status_history';

    protected $fillable = [
        'changed_by_admin_id',
        'order_id',
        'from_status',
        'to_status',
        'note',
        'changed_by_user_id',
    ];

    public function changedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'changed_by_admin_id', 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    // Giữ quan hệ hiển thị tên người thực hiện cho cả dữ liệu cũ và mới.
    public function getActorUserIdAttribute(): ?int
    {
        return $this->changed_by_admin_id ?? $this->changed_by_user_id;
    }

    protected static function booted(): void
    {
        static::saving(function (self $row): void {
            if ($row->changed_by_admin_id !== null && $row->changed_by_user_id !== null) {
                throw new \LogicException('Mỗi dòng chỉ có một người thực hiện.');
            }
        });
    }
}
