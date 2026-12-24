<?php

// Định nghĩa các route cho lệnh console tùy chỉnh.

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('vnpay:expire', function () {
    $payments = app(\App\Services\VNPayPayments::class);
    \App\Models\Order::where('payment_method', 'vnpay')->where('status', 'pending')
        ->where('payment_status', 'unpaid')
        ->whereHas('payments', fn ($query) => $query->where('expires_at', '<=', now()))
        ->select('id')->chunkById(100, function ($orders) use ($payments) {
            foreach ($orders as $order) {
                $payments->expire($order->id);
            }
        });
})->purpose('Hủy đơn VNPay đã hết thời gian thanh toán');

\Illuminate\Support\Facades\Schedule::command('vnpay:expire')->everyMinute();
