<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ReturnRequest;
use Illuminate\Support\Facades\DB;

class OrderRefundService
{
    public function __construct(private InventoryService $inventory) {}

    public function record(Order $order, int $amount, string $reference, string $note, ?ReturnRequest $return = null, bool $restock = false): void
    {
        DB::transaction(function () use ($order, $amount, $reference, $note, $return, $restock) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $request = $order->returnRequest()->lockForUpdate()->first();
            if ($return && (! $request?->is($return) || $request->status !== 'approved')) {
                throw new \DomainException('Chỉ có thể đánh dấu hoàn tiền cho yêu cầu đã chấp nhận.');
            }
            if (! in_array($order->payment_status, ['paid', 'partially_refunded'], true)) {
                throw new \DomainException($order->payment_status === 'unpaid' ? 'Không thể hoàn tiền cho đơn chưa thanh toán.' : 'Đơn đã hoàn đủ tiền.');
            }
            if (! in_array($order->status, ['completed', 'cancelled'], true) || (! $return && $request?->status === 'approved')) {
                throw new \DomainException('Chỉ hoàn tiền cho đơn đã hoàn thành hoặc đã hủy. Hãy xử lý yêu cầu trả hàng đã duyệt trước.');
            }
            if ($return && (int) $request->refund_amount !== $amount) {
                throw new \DomainException('Số tiền hoàn đã thay đổi, vui lòng tải lại.');
            }
            $ledger = DB::table('order_refunds')->where('order_id', $order->id);
            // A surrounding transaction may have opened a snapshot before the order lock.
            if ((clone $ledger)->where('reference', $reference)->lockForUpdate()->exists()) {
                throw new \DomainException('Mã hoàn tiền đã được ghi nhận.');
            }
            $total = (int) (clone $ledger)->lockForUpdate()->sum('amount') + $amount;
            // COD is collected in full. Legacy VNPay orders may predate payment transactions.
            $received = $order->payment_method === 'vnpay'
                ? ($order->payments()->where('status', 'paid')->value('amount') ?? ($order->payments()->exists() ? 0 : $order->total))
                : $order->total;
            if ($amount < 1 || $total > $received || $total > $order->total) {
                throw new \DomainException('Số tiền hoàn phải dương và không vượt số tiền còn có thể hoàn.');
            }
            if ($return) {
                if ($restock) {
                    $this->inventory->restoreReturnedOrder($order, $request);
                }
                $request->update(['status' => 'refunded', 'refunded_at' => now()]);
            }
            $actor = Admin::record(auth()->id());
            $ledger->insert([
                'order_id' => $order->id,
                'admin_id' => $actor,
                'amount' => $amount,
                'reference' => $reference,
                'note' => $note,
                'created_at' => now(),
            ]);
            $from = $order->payment_status;
            $to = $total === $received ? 'refunded' : 'partially_refunded';
            $order->update(['payment_status' => $to]);
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by_admin_id' => $actor,
                'from_status' => $order->status,
                'to_status' => $order->status,
                'note' => "[Payment] $from → $to • Hoàn $amount đ",
            ]);
        });
    }
}
