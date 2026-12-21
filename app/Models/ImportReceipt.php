<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ImportReceipt extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Nháp',
        self::STATUS_COMPLETED => 'Đã nhập kho',
        self::STATUS_CANCELLED => 'Đã hủy',
    ];

    protected $fillable = [
        'code',
        'supplier_id',
        'warehouse_id',
        'status',
        'invoice_symbol',
        'invoice_number',
        'invoice_date',
        'subtotal',
        'discount_amount',
        'shipping_fee',
        'tax_amount',
        'total',
        'note',
        'created_by',
        'confirmed_by',
        'confirmed_at',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'confirmed_at' => 'datetime',
        'subtotal' => 'integer',
        'discount_amount' => 'integer',
        'shipping_fee' => 'integer',
        'tax_amount' => 'integer',
        'total' => 'integer',
    ];

    public function confirmerProfile(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'confirmed_by', 'user_id');
    }

    public function creatorProfile(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by', 'user_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ImportReceiptDetail::class);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Sinh mã phiếu kế tiếp dạng PN-YYYY-NNNN.
     * Chỉ dùng khi tạo mới, không đảm bảo unique dưới tải cao —
     * unique index ở DB là chốt chặn cuối.
     */
    public static function nextCode(): string
    {
        $prefix = 'PN-'.now()->format('Y').'-';
        $sequenceDate = 'PN-'.now()->format('Y');

        return DB::transaction(function () use ($prefix, $sequenceDate): string {
            DB::table('order_number_sequences')->insertOrIgnore([
                'sequence_date' => $sequenceDate,
                'last_number' => 0,
            ]);

            $sequence = DB::table('order_number_sequences')
                ->where('sequence_date', $sequenceDate)
                ->lockForUpdate()
                ->first();

            $latestCode = static::query()
                ->where('code', 'like', $prefix.'%')
                ->orderByDesc('code')
                ->value('code');

            $latestNumber = $latestCode
                ? (int) preg_replace('/\D/', '', substr($latestCode, strlen($prefix)))
                : 0;
            $next = max((int) $sequence->last_number, $latestNumber) + 1;

            DB::table('order_number_sequences')
                ->where('sequence_date', $sequenceDate)
                ->update(['last_number' => $next]);

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
