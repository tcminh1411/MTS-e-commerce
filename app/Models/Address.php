<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'label', 'recipient_name', 'recipient_phone',
        'address_line', 'ward', 'district', 'province', 'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Địa chỉ đầy đủ để hiển thị ở checkout / profile
    public function getFullAddressAttribute(): string
    {
        return collect([$this->address_line, $this->ward, $this->district, $this->province])
            ->filter()
            ->implode(', ');
    }
}
