<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportReceiptDetail extends Model
{
    protected $fillable = [
        'import_receipt_id',
        'product_variant_id',
        'product_name',
        'sku',
        'quantity',
        'unit_cost',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'line_total',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_cost' => 'integer',
        'discount_amount' => 'integer',
        'tax_rate' => 'integer', // null = không chịu thuế, khác 0%
        'tax_amount' => 'integer',
        'line_total' => 'integer',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(ImportReceipt::class, 'import_receipt_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Tính lại tax_amount + line_total từ quantity/unit_cost/discount/tax_rate.
     * Gọi trước khi save để đảm bảo đồng bộ.
     */
    public function recalculate(): void
    {
        $lineSubtotal = $this->unit_cost * $this->quantity;
        $taxable = max(0, $lineSubtotal - (int) $this->discount_amount);

        $this->tax_amount = $this->tax_rate === null
            ? 0
            : (int) round($taxable * (int) $this->tax_rate / 100);

        $this->line_total = $taxable + $this->tax_amount;
    }
}
