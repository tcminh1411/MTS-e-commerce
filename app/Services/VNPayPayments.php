<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VNPayPayments
{
    public function __construct(private VNPayService $gateway) {}

    public function locate(string $ref): ?Order
    {
        $id = PaymentTransaction::where('reference', $ref)->value('order_id');
        // URLs issued before this migration used the numeric order ID.
        if (! $id && ! ctype_digit($ref)) {
            return null;
        }

        return Order::where('payment_method', 'vnpay')
            ->when(! $id, fn ($q) => $q->doesntHave('payments'))
            ->find($id ?: $ref);
    }

    public function retry(Order $order, string $ip): string
    {
        return DB::transaction(function () use ($order, $ip) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $last = $order->payments()->latest('id')->lockForUpdate()->first();
            abort_unless($last?->retryable($order), 409, 'Đơn chưa đủ điều kiện thanh toán lại.');
            $order->payments()->create([
                'reference' => (string) Str::ulid(),
                'amount' => $last->amount,
                'expires_at' => $last->expires_at,
                'cart_snapshot' => $last->cart_snapshot,
            ]);

            return $this->gateway->buildPaymentUrl($order, $ip);
        }, 3);
    }

    public function receive(Order $order, array $p): string
    {
        return DB::transaction(function () use ($order, $p) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $ref = $p['vnp_TxnRef'];
            $tx = $order->payments()->where('reference', $ref)->lockForUpdate()->first();
            if ($order->payment_method !== 'vnpay' || ($tx && $tx->reference !== $ref)) {
                return '01';
            }
            if (($p['vnp_Amount'] ?? '') !== (string) ($order->total * 100)
                || ($tx && $tx->amount !== $order->total)) {
                return '04';
            }
            if (! $tx) {
                if ($ref !== (string) $order->id || $order->payments()->exists()) {
                    return '01';
                }
                if ($order->payment_status === 'paid') {
                    return '02';
                }
                $tx = $order->payments()->create([
                    'reference' => $ref, 'amount' => $order->total,
                    'expires_at' => ($order->placed_at ?? $order->created_at)->copy()->addMinutes(15),
                ]);
            }

            $success = $this->gateway->isSuccessResponse($p);
            if (in_array($tx->status, ['paid', 'review'], true)
                || (! $success && $tx->status === 'failed')) {
                return '02';
            }

            $tx->fill([
                'gateway_number' => $p['vnp_TransactionNo'] ?? null,
                'response_code' => $p['vnp_ResponseCode'],
                'gateway_status' => $p['vnp_TransactionStatus'],
                'received_at' => now(),
            ]);
            if (! $success) {
                // Unknown / pending outcomes must not open a second payment.
                if ($tx->status === 'pending' && $p['vnp_TransactionStatus'] === '02' && $p['vnp_ResponseCode'] !== '00') {
                    $tx->status = 'failed';
                }
                $tx->save();

                return '00';
            }

            $this->cancelIfDue($order, $tx);
            if ($order->status === 'cancelled' || $order->payment_status !== 'unpaid') {
                $tx->update(['status' => 'review']);
                $this->history($order, $order->status, "VNPay đã thu tiền, cần đối soát. Mã $ref");
                DB::afterCommit(function () use ($order, $ref) {
                    notifyAdmins('Đối soát VNPay', "Đơn {$order->order_number} • $ref",
                        route('admin.orders.show', $order), 'order.view');
                });

                return '00';
            }

            $from = $order->status;
            $order->update([
                'payment_status' => 'paid',
                'status' => $from === 'pending' ? 'confirmed' : $from,
            ]);
            $tx->update(['status' => 'paid']);
            $this->history($order, $from, "VNPay đã thanh toán. Mã $ref");
            foreach ($tx->cart_snapshot ?? [] as $row) {
                $item = CartItem::where('cart_id', $row['cart_id'])->where('variant_id', $row['variant_id'])
                    ->lockForUpdate()->find($row['id']);
                if (! $item || $item->quantity < $row['quantity']) {
                    continue;
                }
                if ((int) $item->quantity === (int) $row['quantity']) {
                    $item->delete();
                } else {
                    $item->decrement('quantity', $row['quantity']);
                }
            }

            return '00';
        }, 3);
    }

    public function expire(int $id): void
    {
        DB::transaction(function () use ($id) {
            $order = Order::lockForUpdate()->find($id);
            $tx = $order?->payments()->latest('id')->lockForUpdate()->first();
            if ($tx) {
                $this->cancelIfDue($order, $tx);
            }
        }, 3);
    }

    private function cancelIfDue(Order $order, PaymentTransaction $tx): void
    {
        if ($order->payment_method === 'vnpay' && $order->status === 'pending'
            && $order->payment_status === 'unpaid' && now()->gte($tx->expires_at) && ! app(InventoryService::class)->hasUnreturnedOrderStock($order)) {
            $order->update(['status' => 'cancelled']);
            app(InventoryService::class)->releaseReservation($order);
            $order->payments()->where('status', 'pending')->update(['status' => 'expired']);
            $this->history($order, 'pending', 'Hết 15 phút chờ thanh toán VNPay.');
        }
    }

    private function history(Order $order, string $from, string $note): void
    {
        $order->statusHistory()->create([
            'from_status' => $from, 'to_status' => $order->status, 'note' => $note,
        ]);
    }
}
