<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReturnRequestController extends Controller
{
    /**
     * Form tạo yêu cầu trả hàng.
     */
    public function create(Order $order): View|RedirectResponse
    {
        $this->authorizeOrder($order);

        if ($order->status !== 'completed') {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Chỉ có thể yêu cầu trả hàng khi đơn đã hoàn thành.');
        }

        if ($error = $this->returnDeadlineError($order)) {
            return redirect()->route('orders.show', $order)->with('error', $error);
        }

        if ($order->returnRequest) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Đơn hàng này đã có yêu cầu trả hàng.');
        }

        return view('shop.orders.return-create', compact('order'));
    }

    /**
     * Lưu yêu cầu trả hàng.
     */
    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($order);

        if ($order->status !== 'completed') {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Chỉ có thể yêu cầu trả hàng khi đơn đã hoàn thành.');
        }

        if ($error = $this->returnDeadlineError($order)) {
            return redirect()->route('orders.show', $order)->with('error', $error);
        }

        if ($order->returnRequest) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Đơn hàng này đã có yêu cầu trả hàng.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'reason.required' => 'Vui lòng nhập lý do trả hàng.',
            'reason.min' => 'Lý do cần ít nhất 10 ký tự.',
            'reason.max' => 'Lý do tối đa 2000 ký tự.',
        ]);

        $returnRequest = DB::transaction(function () use ($order, $data) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $this->authorizeOrder($locked);
            if ($locked->returnRequest()->lockForUpdate()->exists()) {
                return null;
            }

            return $locked->returnRequest()->create([
                'user_id' => $locked->user_id,
                'reason' => $data['reason'],
                'status' => 'pending',
                'requested_at' => now(),
            ]);
        });
        if (! $returnRequest) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Đơn hàng này đã có yêu cầu trả hàng.');
        }

        notifyAdmins(
            'Yêu cầu trả hàng',
            'Đơn '.$order->order_number.' có yêu cầu trả hàng mới.',
            route('admin.orders.returns.show', $returnRequest),
            'order.refund',
        );

        return redirect()->route('orders.show', $order)
            ->with('success', 'Đã gửi yêu cầu trả hàng. Chúng tôi sẽ xử lý trong thời gian sớm nhất.');
    }

    private function returnDeadlineError(Order $order): ?string
    {
        // Bỏ qua lịch sử cập nhật thanh toán khi đơn vẫn ở trạng thái hoàn thành.
        $completedAt = $order->statusHistory()
            ->where('to_status', 'completed')
            ->where(fn ($query) => $query->whereNull('from_status')->orWhere('from_status', '!=', 'completed'))
            ->first()?->created_at;

        if (! $completedAt) {
            return 'Chưa xác định được ngày hoàn thành. Vui lòng liên hệ cửa hàng để được hỗ trợ đổi trả.';
        }

        return now()->gt($completedAt->copy()->addDays(7))
            ? 'Đã quá thời hạn 7 ngày đổi trả cho đơn hàng này.'
            : null;
    }

    /**
     * Authorization: giống OrderController::show().
     */
    private function authorizeOrder(Order $order): void
    {
        if (Auth::check()) {
            abort_unless($order->user_id === Auth::id(), 403, 'Bạn không có quyền thao tác đơn này.');
        } else {
            $allowed = $order->user_id === null && in_array($order->id, session('guest_order_ids', []), true);
            abort_unless($allowed, 403, 'Bạn không có quyền thao tác đơn này.');
        }
    }
}
