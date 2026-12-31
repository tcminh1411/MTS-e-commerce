<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'moderated_by_admin_id',
        'user_id',
        'product_id',
        'order_id',
        'rating',
        'comment',
        'is_visible',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_visible' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (Review $review) => $review->product?->recalculateRating());
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'moderated_by_admin_id', 'user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Trả về chuỗi sao cho rating (vd: rating=4 → "★★★★☆").
     */
    public function getStarsAttribute(): string
    {
        $r = max(0, min(5, (int) $this->rating));

        return str_repeat('★', $r).str_repeat('☆', 5 - $r);
    }
}
