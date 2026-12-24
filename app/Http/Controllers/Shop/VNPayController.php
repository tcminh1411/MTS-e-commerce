<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\VNPayPayments;
use App\Services\VNPayService;
use Illuminate\Http\Request;

class VNPayController extends Controller
{
    public function __construct(private VNPayService $gateway, private VNPayPayments $payments) {}

    public function return(Request $request)
    {
        $p = $request->query();
        if (! $this->valid($p)
            || ! ($order = $this->payments->locate($p['vnp_TxnRef']))
            || ($p['vnp_Amount'] ?? '') !== (string) ($order->total * 100)) {
            return redirect()->route('cart.index')->with('error', 'Không xác thực được kết quả VNPay.');
        }
        $this->authorizeBuyer($order);

        return response()->view('shop.orders.vnpay-result', [
            'order' => $order, 'state' => $this->state($order),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function ipn(Request $request)
    {
        $p = $request->query();
        if (! $this->valid($p)) {
            $code = '97';
        } else {
            $order = $this->payments->locate($p['vnp_TxnRef']);
            $code = $order ? $this->payments->receive($order, $p) : '01';
        }
        $messages = ['00' => 'Confirm Success', '01' => 'Order not found',
            '02' => 'Order already confirmed', '04' => 'Invalid amount', '97' => 'Invalid signature'];

        return response()->json(['RspCode' => $code, 'Message' => $messages[$code]])
            ->header('Cache-Control', 'no-store');
    }

    public function retry(Request $request, Order $order)
    {
        $this->authorizeBuyer($order);

        return redirect()->away($this->payments->retry($order, $request->ip()));
    }

    public function status(Order $order)
    {
        $this->authorizeBuyer($order);

        return response()->json(['state' => $this->state($order)])->header('Cache-Control', 'private, no-store');
    }

    private function valid(array $p): bool
    {
        return filled(config('vnpay.tmn_code')) && ($p['vnp_TmnCode'] ?? null) === config('vnpay.tmn_code')
            && $this->gateway->verifySignature($p)
            && preg_match('/^[a-zA-Z0-9_-]{1,100}$/D', $p['vnp_TxnRef'] ?? '')
            && preg_match('/^\d{2}$/D', $p['vnp_ResponseCode'] ?? '')
            && preg_match('/^\d{2}$/D', $p['vnp_TransactionStatus'] ?? '')
            && strlen($p['vnp_TransactionNo'] ?? '') <= 64;
    }

    private function authorizeBuyer(Order $order): void
    {
        abort_unless($order->payment_method === 'vnpay' && (auth()->check()
            ? $order->user_id === auth()->id()
            : $order->user_id === null && in_array($order->id, session('guest_order_ids', []), true)), 403);
    }

    private function state(Order $order): string
    {
        if ($order->payments()->where('status', 'review')->exists()) {
            return 'review';
        }
        if ($order->status === 'cancelled' || $order->payment_status !== 'unpaid') {
            return 'finished';
        }

        return $order->payments()->latest('id')->first()?->retryable($order) ? 'failed' : 'waiting';
    }
}
