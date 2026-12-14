<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AttributeValue extends Model
{
    protected $fillable = ['attribute_id', 'value', 'slug', 'color_code', 'sort_order'];

    /** Màu chữ đen hoặc trắng có độ tương phản cao hơn trên nền đã chọn. */
    public function swatch(): ?array
    {
        if ($this->attribute?->type !== 'color' || ! preg_match('/^#[0-9a-f]{6}$/iD', (string) $this->color_code)) {
            return null;
        }

        $channels = str_split(substr($this->color_code, 1), 2);
        [$r, $g, $b] = array_map(static function (string $hex): float {
            $c = hexdec($hex) / 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $channels);
        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return [
            'backgroundColor' => $this->color_code,
            'color' => ($luminance + 0.05) ** 2 >= 0.0525 ? '#000000' : '#ffffff',
            'borderColor' => $luminance > 0.65 ? '#64748b' : 'rgba(0,0,0,0.28)',
        ];
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductVariant::class,
            'variant_attribute_values',
            'attribute_value_id',
            'variant_id'
        );
    }
}
