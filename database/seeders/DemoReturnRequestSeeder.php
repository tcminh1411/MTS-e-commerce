<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;

class DemoReturnRequestSeeder extends Seeder
{
    public function run(InventoryService $inventoryService): void
    {
        $eligibleOrders = Order::query()
            ->where('status', 'completed')
            ->whereNotIn('id', ReturnRequest::pluck('order_id'))
            ->orderByDesc('id')
            ->take(3)
            ->get();

        $adminId = User::where('email', 'admin@gmail.com')->value('id');
        if (! $adminId || $eligibleOrders->count() < 3) {
            return;
        }

        $statuses = ['pending', 'approved', 'refunded'];
        $reasons = [
            'Sản phẩm bị trầy xước nhẹ ở viền máy và không đồng ý giữ lại.',
            'Cấu hình nhận được khác với cấu hình đã chọn trong đơn hàng.',
            'Thiết bị phát hiện lỗi kỹ thuật sau khi thử nghiệm ban đầu.',
        ];

        foreach ($eligibleOrders->values() as $index => $order) {
            $requestedAt = $order->created_at->copy()->addDays(2);
            $status = $statuses[$index];
            $data = [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'reason' => $reasons[$index],
                'status' => $status,
                'requested_at' => $requestedAt,
            ];

            if ($status !== 'pending') {
                $data['admin_note'] = $status === 'refunded'
                    ? 'Đã kiểm tra và hoàn tiền qua chuyển khoản.'
                    : 'Đã xác nhận đổi trả theo chính sách.';
                $data['processed_by_admin_id'] = \App\Models\Admin::record($adminId);
                $data['processed_at'] = $requestedAt->copy()->addDay();
            }

            if ($status === 'approved') {
                $data['refund_amount'] = (int) $order->total;
                $data['refund_method'] = 'bank_transfer';
            }

            if ($status === 'refunded') {
                $data['refund_amount'] = (int) $order->total;
                $data['refund_method'] = 'bank_transfer';
                $data['refunded_at'] = $requestedAt->copy()->addDays(3);
            }

            $returnRequest = ReturnRequest::create($data);
            if ($status === 'refunded') {
                $inventoryService->restoreReturnedOrder($order, $returnRequest);
                $order->update(['payment_status' => 'refunded']);
            }
        }
    }
}
