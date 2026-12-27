<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Http\Controllers\Controller;
use App\Support\AdminSort;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReturnRequestController extends Controller
{
    public function index(Request $request): View
    {
        $extra = request()->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', \Illuminate\Validation\Rule::when(request()->filled('date_from'), 'after_or_equal:date_from')],
        ]);

        $columnMap = [
            1 => fn () => \App\Models\Order::query()->select('orders.order_number')->whereColumn('orders.id', 'return_requests.order_id'),
            5 => 'requested_at',
        ];

        $query = ReturnRequest::with([
            'order:id,order_number,total,user_id',
            'user:id,full_name,email',
        ])
            ->when(isset($extra['date_from']), fn ($q) => $q->where('requested_at', '>=', $extra['date_from'].' 00:00:00'))
            ->when(isset($extra['date_to']), fn ($q) => $q->where('requested_at', '<', \Carbon\CarbonImmutable::parse($extra['date_to'])->addDay()->startOfDay()))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap));

        if ($request->filled('status') && array_key_exists($request->status, ReturnRequest::STATUSES)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $q = $request->search;
            $query->whereHas('order', fn ($qq) => $qq->where('order_number', 'like', "%{$q}%"));
        }

        $returns = $query->paginate(20)->withQueryString();

        return view('admin.returns.index', [
            'returns' => $returns,
            'statuses' => ReturnRequest::STATUSES,
        ]);
    }

    public function show(ReturnRequest $returnRequest): View
    {
        $returnRequest->load([
            'order.items',
            'order.user:id,full_name,email',
            'user:id,full_name,email',
            'processedBy:id,full_name',
        ]);

        return view('admin.returns.show', [
            'return' => $returnRequest,
            'statuses' => ReturnRequest::STATUSES,
            'refundMethods' => ReturnRequest::REFUND_METHODS,
        ]);
    }

    public function approve(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        if ($returnRequest->status !== 'pending') {
            return back()->with('error', 'Chỉ có thể duyệt yêu cầu đang chờ xử lý.');
        }

        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'refund_amount' => ['required', 'integer', 'min:0', 'max:'.$returnRequest->order->total],
            'refund_method' => ['required', 'string', 'in:'.implode(',', array_keys(ReturnRequest::REFUND_METHODS))],
        ], [
            'refund_amount.required' => 'Vui lòng nhập số tiền hoàn.',
            'refund_amount.max' => 'Số tiền hoàn không được vượt quá tổng đơn hàng.',
            'refund_method.required' => 'Vui lòng chọn hình thức hoàn tiền.',
            'refund_method.in' => 'Hình thức hoàn tiền không hợp lệ.',
        ]);

        DB::transaction(function () use ($returnRequest, $data) {
            $returnRequest->update([
                'status' => 'approved',
                'admin_note' => $data['admin_note'] ?? null,
                'refund_amount' => $data['refund_amount'],
                'refund_method' => $data['refund_method'],
                'processed_by_admin_id' => Admin::record(Auth::id()),
                'processed_at' => now(),
            ]);
        });

        return back()->with('success', 'Đã chấp nhận yêu cầu trả hàng.');
    }

    public function reject(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        if ($returnRequest->status !== 'pending') {
            return back()->with('error', 'Chỉ có thể từ chối yêu cầu đang chờ xử lý.');
        }

        $data = $request->validate([
            'admin_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'admin_note.required' => 'Vui lòng nhập lý do từ chối.',
            'admin_note.min' => 'Lý do từ chối cần ít nhất 5 ký tự.',
        ]);

        $returnRequest->update([
            'status' => 'rejected',
            'admin_note' => $data['admin_note'],
            'processed_by_admin_id' => Admin::record(Auth::id()),
            'processed_at' => now(),
        ]);

        return back()->with('success', 'Đã từ chối yêu cầu trả hàng.');
    }

    public function markRefunded(
        ReturnRequest $returnRequest,
        InventoryService $inventoryService
    ): RedirectResponse {
        try {
            $updated = DB::transaction(function () use ($returnRequest, $inventoryService): bool {
                $returnRequest = ReturnRequest::query()
            ->addSelect([
                'order_number' => \App\Models\Order::query()->select('order_number')->whereColumn('orders.id', 'return_requests.order_id')->limit(1),
                'order_total'  => \App\Models\Order::query()->select('total')->whereColumn('orders.id', 'return_requests.order_id')->limit(1),
            ])
                    ->whereKey($returnRequest->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($returnRequest->status !== 'approved') {
                    return false;
                }

                $order = Order::query()
                    ->whereKey($returnRequest->order_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($order->payment_status !== 'paid') {
                    throw new \RuntimeException('Không thể hoàn tiền cho đơn chưa thanh toán.');
                }

                $inventoryService->restoreReturnedOrder($order, $returnRequest);

                $returnRequest->update([
                    'status' => 'refunded',
                    'refunded_at' => now(),
                ]);

                $order->update([
                    'payment_status' => 'refunded',
                ]);

                return true;
            });
        } catch (\RuntimeException|\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if (! $updated) {
            return back()->with('error', 'Chỉ có thể đánh dấu hoàn tiền cho yêu cầu đã chấp nhận.');
        }

        return back()->with('success', 'Đã đánh dấu hoàn tiền thành công.');
    }
}
