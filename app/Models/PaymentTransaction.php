<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    protected $attributes = ['status' => 'pending'];

    protected $fillable = [
        'reference', 'amount', 'status', 'gateway_number', 'response_code',
        'gateway_status', 'expires_at', 'received_at', 'cart_snapshot',
    ];

    protected $casts = [
        'amount' => 'integer', 'expires_at' => 'datetime',
        'received_at' => 'datetime', 'cart_snapshot' => 'array',
    ];

    public function payable(Order $order): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture()
            && $order->payment_method === 'vnpay' && $order->payment_status === 'unpaid'
            && $order->status === 'pending' && $this->amount === $order->total;
    }

    public function retryable(Order $order): bool
    {
        return $this->status === 'failed' && $this->expires_at->isFuture()
            && $order->payment_method === 'vnpay' && $order->payment_status === 'unpaid'
            && $order->status === 'pending' && $this->amount === $order->total;
    }
}
