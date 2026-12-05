<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'name',
        'tax_code',
        'phone',
        'email',
        'address',
        'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function importReceipts(): HasMany
    {
        return $this->hasMany(ImportReceipt::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
