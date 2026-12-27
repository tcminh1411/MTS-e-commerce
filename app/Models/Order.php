<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Chưa thanh toán',
        'paid' => 'Đã thanh toán',
        'partially_refunded' => 'Đã hoàn một phần',
        'refunded' => 'Đã hoàn tiền',
    ];

    public function paymentLabel(): string
    {
        return $this->awaitingCod() ? 'Chờ đối soát COD' : (self::PAYMENT_STATUSES[$this->payment_status] ?? $this->payment_status);
    }

    protected $fillable = [
        'processed_by_admin_id',
        'order_number',
        'user_id',
        'guest_email',
        'status',
        'payment_status',
        'payment_method',
        'subtotal',
        'discount_amount',
        'shipping_fee',
        'total',
        'coupon_code',
        'shipping_zone_id',
        'shipping_rate_id',
        'shipping_rate_name',
        'recipient_name',
        'recipient_phone',
        'recipient_email',
        'shipping_address',
        'note',
        'placed_at',
    ];

    protected $casts = [
        'placed_at' => 'datetime',
        'subtotal' => 'integer',
        'discount_amount' => 'integer',
        'shipping_fee' => 'integer',
        'total' => 'integer',
    ];

    public function processor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'processed_by_admin_id', 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function canCollectCod(): bool
    {
        return $this->payment_method === 'cod' && $this->payment_status === 'unpaid' && $this->status !== 'cancelled';
    }

    public function awaitingCod(): bool
    {
        return $this->canCollectCod() && $this->status === 'completed';
    }

    public function canProgress(): bool
    {
        return $this->payment_method !== 'vnpay' || $this->payment_status === 'paid';
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function shippingRate(): BelongsTo
    {
        return $this->belongsTo(ShippingRate::class);
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function returnRequest(): HasOne
    {
        return $this->hasOne(ReturnRequest::class);
    }

    public function couponUsage(): HasOne
    {
        return $this->hasOne(CouponUsage::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    protected static function booted(): void
    {
        // Tự động cộng/trừ sold_count khi trạng thái đơn hàng thay đổi
        static::updated(function ($order) {
            // Nếu đơn hàng chuyển sang "Hoàn thành" (completed)
            if ($order->wasChanged('status') && $order->status === 'completed') {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)->increment('sold_count', $item->quantity);
                    }
                }
            }

            if ($order->wasChanged('status')
                && $order->getRawOriginal('status') === 'completed'
                && $order->status === 'cancelled') {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)->decrement('sold_count', $item->quantity);
                    }
                }
            }
        });
    }
}
