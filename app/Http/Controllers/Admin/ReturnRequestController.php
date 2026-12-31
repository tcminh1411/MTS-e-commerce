<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\OrderRefundService;
use App\Support\AdminSort;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReturnRequestController extends Controller
{
    public function index(Request $request): View
    {
        $extra = request()->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when(request()->filled('date_from'), 'after_or_equal:date_from')],
        ]);

        $columnMap = [
            1 => fn () => Order::query()->select('orders.order_number')->whereColumn('orders.id', 'return_requests.order_id'),
            5 => 'requested_at',
        ];

        $query = ReturnRequest::with([
            'order:id,order_number,total,user_id',
            'user:id,full_name,email',
        ])
            ->when(isset($extra['date_from']), fn ($q) => $q->where('requested_at', '>=', $extra['date_from'].' 00:00:00'))
            ->when(isset($extra['date_to']), fn ($q) => $q->where('requested_at', '<', CarbonImmutable::parse($extra['date_to'])->addDay()->startOfDay()))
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
            'refund_amount' => ['required', 'integer', 'min:1', 'max:'.$returnRequest->order->total],
            'refund_method' => ['required', 'string', 'in:'.implode(',', array_keys(ReturnRequest::REFUND_METHODS))],
        ], [
            'refund_amount.min' => 'Số tiền hoàn phải lớn hơn 0.',
            'refund_amount.required' => 'Vui lòng nhập số tiền hoàn.',
            'refund_amount.max' => 'Số tiền hoàn không được vượt quá tổng đơn hàng.',
            'refund_method.required' => 'Vui lòng chọn hình thức hoàn tiền.',
            'refund_method.in' => 'Hình thức hoàn tiền không hợp lệ.',
        ]);

        DB::transaction(function () use ($returnRequest, $data) {
            $order = Order::lockForUpdate()->findOrFail($returnRequest->order_id);
            $remaining = $order->total - DB::table('order_refunds')->where('order_id', $order->id)->lockForUpdate()->sum('amount');
            if ($order->payment_status === 'refunded' || $data['refund_amount'] > $remaining) {
                throw ValidationException::withMessages(['refund_amount' => 'Số tiền vượt phần còn có thể hoàn.']);
            }
            $changed = ReturnRequest::whereKey($returnRequest->id)->where('status', 'pending')->update([
                'status' => 'approved',
                'admin_note' => $data['admin_note'] ?? null,
                'refund_amount' => $data['refund_amount'],
                'refund_method' => $data['refund_method'],
                'processed_by_admin_id' => Admin::record(Auth::id()),
                'processed_at' => now(),
            ]);
            abort_unless($changed, 409, 'Yêu cầu đã được xử lý.');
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

        $changed = ReturnRequest::whereKey($returnRequest->id)->where('status', 'pending')->update([
            'status' => 'rejected',
            'admin_note' => $data['admin_note'],
            'processed_by_admin_id' => Admin::record(Auth::id()),
            'processed_at' => now(),
        ]);

        abort_unless($changed, 409, 'Yêu cầu đã được xử lý.');

        return back()->with('success', 'Đã từ chối yêu cầu trả hàng.');
    }

    public function markRefunded(Request $request, ReturnRequest $returnRequest, OrderRefundService $refunds): RedirectResponse
    {
        $request->validate(['returned_to_stock' => ['sometimes', 'accepted']]);
        try {
            $refunds->record(
                $returnRequest->order,
                (int) $returnRequest->refund_amount,
                'return-'.$returnRequest->id,
                'Trả hàng #'.$returnRequest->id.' '.$returnRequest->refund_method,
                $returnRequest,
                $request->boolean('returned_to_stock'),
            );
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã đánh dấu hoàn tiền thành công.');
    }

    public function refund(Request $request, Order $order, OrderRefundService $refunds): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reference' => ['required', 'string', 'max:90'],
            'reason' => ['required', 'string', 'max:500'],
            'confirmed' => ['accepted'],
        ], [
            'amount.min' => 'Số tiền hoàn phải lớn hơn 0.',
            'amount.integer' => 'Số tiền hoàn phải là số nguyên.',
            'confirmed.accepted' => 'Cần xác nhận đã hoàn tiền cho khách.',
            'reference.required' => 'Vui lòng nhập mã giao dịch hoàn tiền.',
            'reason.required' => 'Vui lòng nhập lý do hoàn tiền.',
            'amount.required' => 'Vui lòng nhập số tiền hoàn.',
        ]);
        try {
            $refunds->record($order, (int) $data['amount'], 'manual-'.$data['reference'], $data['reason']);
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã ghi nhận khoản hoàn tiền.');
    }
}
