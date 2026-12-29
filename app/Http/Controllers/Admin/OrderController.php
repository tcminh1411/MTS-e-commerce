<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Support\AdminSort;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /** Các trạng thái hợp lệ của đơn hàng */
    public const STATUSES = [
        'pending' => 'Chờ xử lý',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];

    private const NEXT_STATUSES = [
        'pending' => 'confirmed',
        'confirmed' => 'shipping',
        'shipping' => 'completed',
    ];

    /** Các trạng thái thanh toán hợp lệ */
    public const PAYMENT_STATUSES = Order::PAYMENT_STATUSES;

    /* ==================== INDEX ==================== */

    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'payment_method' => ['nullable', 'string', 'in:cod,vnpay'],
            'payment_status' => ['nullable', Rule::in(array_keys(self::PAYMENT_STATUSES))],
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('date_from'), 'after_or_equal:date_from')],
            'cod_reconciliation' => ['nullable', 'boolean'],
        ]);

        $columnMap = [
            0 => 'order_number',
            1 => 'recipient_name',
            2 => 'total',
        ];
        $columnMap += array_combine($columnMap, $columnMap) + ['id' => 'id'];

        $orders = Order::query()
            ->with(['user:id,full_name,email'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['payment_status']), fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when(filled($filters['search'] ?? null), function ($q) use ($filters) {
                $kw = trim($filters['search']);
                $q->where(function ($sub) use ($kw) {
                    $sub->where('order_number', 'like', "%{$kw}%")
                        ->orWhere('recipient_phone', 'like', "%{$kw}%")
                        ->orWhere('recipient_name', 'like', "%{$kw}%")
                        ->orWhere('recipient_email', 'like', "%{$kw}%");
                });
            })
            ->when(! empty($filters['date_from']), fn ($q) => $q->where('created_at', '>=', $filters['date_from'].' 00:00:00'))
            ->when(! empty($filters['date_to']), fn ($q) => $q->where('created_at', '<', CarbonImmutable::parse($filters['date_to'])->addDay()->startOfDay()))
            ->when(isset($filters['payment_method']), fn ($q) => $q->where('payment_method', $filters['payment_method']))
            ->when(($filters['cod_reconciliation'] ?? false), fn ($q) => $q->where('payment_method', 'cod')->where('status', 'completed')->where('payment_status', 'unpaid'))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap))
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => self::STATUSES,
            'paymentStatuses' => self::PAYMENT_STATUSES,
            'codReconciliationCount' => Order::where('payment_method', 'cod')->where('status', 'completed')->where('payment_status', 'unpaid')->count(),
        ]);
    }

    /* ==================== SHOW ==================== */

    public function show(Order $order, InventoryService $inventoryService)
    {
        $order->load([
            'user:id,full_name,email',
            'items.product.images',
            'items.variant.attributeValues.attribute',
            'shippingZone',
            'shippingRate',
            'statusHistory' => fn ($q) => $q->with('changedBy:id,full_name')->orderBy('id'),
        ]);

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_active']);

        $stockException = in_array($order->status, ['pending', 'confirmed'], true)
            && $inventoryService->hasUnreturnedOrderStock($order);

        return view('admin.orders.show', [
            'stockException' => $stockException,
            'order' => $order,
            'refunds' => auth()->user()->can('order.refund') ? DB::table('order_refunds')->where('order_id', $order->id)->orderBy('id')->get() : collect(),
            'itemsMissingVariant' => $order->items
                ->filter(fn ($item) => ! $item->variant_id || ! $item->variant)
                ->pluck('product_name')
                ->unique()
                ->values(),
            'statuses' => self::STATUSES,
            'availableStatuses' => $this->availableStatuses($order, $stockException),
            'paymentStatuses' => self::PAYMENT_STATUSES,
            'warehouses' => $warehouses,
            'heldWarehouseId' => DB::table('stock_reservations')->where('order_id', $order->id)
                ->where('status', 'held')->value('warehouse_id'),
            'availableWarehouseIds' => $order->status === 'confirmed'
                ? $inventoryService->availableShippingWarehouseIds($order, $warehouses)
                : $warehouses->pluck('id')->all(),
        ]);
    }

    private function availableStatuses(Order $order, bool $stockException): array
    {
        $currentStatus = $order->status;
        if (! isset(self::NEXT_STATUSES[$currentStatus])) {
            return [];
        }
        $nextStatus = $order->canProgress() && auth()->user()->can('order.update') ? (self::NEXT_STATUSES[$currentStatus] ?? null) : null;
        $cancel = auth()->user()->can('order.cancel') && ! $stockException ? 'cancelled' : null;

        return array_filter(
            self::STATUSES,
            fn (string $key): bool => in_array($key, [$currentStatus, $nextStatus, $cancel], true),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /* ==================== UPDATE STATUS ==================== */

    public function updateStatus(
        Request $request,
        Order $order,
        InventoryService $inventoryService,
        OrderService $orderService,
    ) {
        $permission = $request->input('to_status') === 'cancelled' ? 'order.cancel' : 'order.update';
        abort_unless($request->user()->can($permission), 403);

        $data = $request->validate([
            'to_status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'warehouse_id' => [
                'nullable',
                'integer',
                Rule::exists('warehouses', 'id')->where('is_active', true),
            ],
            'note' => ['nullable', 'string', 'max:500'],
            'cancellation_reason' => ['required_if:to_status,cancelled', 'nullable', 'string', 'min:5', 'max:1000'],
            'collect_cod' => ['sometimes', 'accepted'],
            'returned_to_stock' => ['sometimes', 'accepted'],
        ], [
            'cancellation_reason.required_if' => 'Vui lòng nhập lý do hủy đơn.',
            'cancellation_reason.min' => 'Lý do hủy đơn cần ít nhất 5 ký tự.',
            'cancellation_reason.max' => 'Lý do hủy đơn tối đa 1000 ký tự.',
            'returned_to_stock.accepted' => 'Cần xác nhận đã nhận đủ hàng đạt điều kiện nhập kho.',
            'collect_cod.accepted' => 'Cần xác nhận đã thu đủ tiền COD.',
            'to_status.required' => 'Vui lòng chọn trạng thái mới.',
            'to_status.in' => 'Trạng thái không hợp lệ.',
            'warehouse_id.exists' => 'Kho được chọn không tồn tại hoặc đã ngừng hoạt động.',
            'note.max' => 'Ghi chú tối đa 500 ký tự.',
        ]);

        $updated = DB::transaction(function () use ($order, $data, $inventoryService, $orderService): bool {
            $order = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $from = $order->status;

            if (! isset(self::NEXT_STATUSES[$from])) {
                throw ValidationException::withMessages(['to_status' => 'Đơn đã hoàn thành hoặc đã hủy, không thể đổi trạng thái.']);
            }
            if (! $order->canProgress() && $data['to_status'] !== 'cancelled') {
                throw ValidationException::withMessages(['to_status' => 'Chưa nhận được xác nhận thanh toán VNPay.']);
            }

            if ($data['to_status'] === $from) {
                return false;
            }

            if ($data['to_status'] === 'cancelled') {
                $data['note'] = trim(($data['cancellation_reason'] ?? '').(! empty($data['note']) ? "\n".$data['note'] : ''));
                if (in_array($from, ['pending', 'confirmed'], true)
                    && $inventoryService->hasUnreturnedOrderStock($order)) {
                    throw ValidationException::withMessages([
                        'to_status' => 'Phát hiện hàng đã xuất kho chưa được hoàn lại. Vui lòng kiểm tra lịch sử tồn kho trước khi hủy.',
                    ]);
                }
                if ($from === 'shipping' && empty($data['returned_to_stock'])) {
                    throw ValidationException::withMessages([
                        'returned_to_stock' => 'Cần xác nhận đã nhận đủ hàng đạt điều kiện nhập kho trước khi hủy đơn đang giao.',
                    ]);
                }
            }

            $nextStatus = self::NEXT_STATUSES[$from] ?? null;

            if ($data['to_status'] !== 'cancelled' && $data['to_status'] !== $nextStatus) {
                throw ValidationException::withMessages([
                    'to_status' => 'Trạng thái đơn hàng phải được cập nhật theo thứ tự: Chờ xử lý → Đã xác nhận → Đang giao → Hoàn thành. Chỉ có thể hủy trước khi hoàn thành.',
                ]);
            }

            if ($data['to_status'] === 'shipping' && $from !== 'shipping') {
                if (empty($data['warehouse_id'])) {
                    throw ValidationException::withMessages([
                        'warehouse_id' => 'Vui lòng chọn kho để trừ tồn khi chuyển đơn sang đang giao.',
                    ]);
                }

                $inventoryService->deduct($order, (int) $data['warehouse_id']);
                $orderService->snapshotCostAtShipping($order);
            }

            $actorId = Admin::record(Auth::id());
            if (! empty($data['collect_cod'])) {
                abort_unless(auth()->user()->can('order.refund'), 403);
                if ($data['to_status'] !== 'completed' || ! $order->canCollectCod()) {
                    throw ValidationException::withMessages(['to_status' => 'Chỉ xác nhận thu COD khi hoàn thành đơn chưa thanh toán.']);
                }
                $this->collectCod($order, $actorId);
            }
            $order->update([
                'status' => $data['to_status'],
                'processed_by_admin_id' => $order->processed_by_admin_id ?? $actorId,
            ]);

            if ($data['to_status'] === 'cancelled' && in_array($from, ['pending', 'confirmed'], true)) {
                $inventoryService->releaseReservation($order);
            }
            if ($data['to_status'] === 'cancelled' && $from === 'shipping') {
                $inventoryService->restoreShipment($order);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $data['to_status'],
                'note' => $data['note'] ?? null,
                'changed_by_admin_id' => $actorId,
            ]);

            return true;
        }, 3);

        if (! $updated) {
            return back()->with('error', 'Trạng thái mới trùng với trạng thái hiện tại.');
        }

        DB::afterCommit(fn () => notifyAdmins(
            'Cập nhật trạng thái đơn hàng',
            'Đơn #'.$order->id.' chuyển sang trạng thái: '.self::STATUSES[$data['to_status']],
            route('admin.orders.show', $order),
            'order.view',
        ));

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng.');
    }

    /* ==================== UPDATE PAYMENT STATUS ==================== */

    public function updatePaymentStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'payment_status' => ['required', Rule::in(array_keys(self::PAYMENT_STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'payment_status.required' => 'Vui lòng chọn trạng thái thanh toán.',
            'payment_status.in' => 'Trạng thái thanh toán không hợp lệ.',
            'note.max' => 'Ghi chú tối đa 500 ký tự.',
        ]);

        $updated = DB::transaction(function () use ($order, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($data['payment_status'] !== 'paid' || ! $order->canCollectCod()) {
                return false;
            }
            $this->collectCod($order, Admin::record(Auth::id()), $data['note'] ?? null);

            return true;
        });
        if (! $updated) {
            return back()->with('error', 'Chỉ có thể xác nhận thu tiền cho đơn COD chưa thanh toán và chưa hủy.');
        }

        return back()->with('success', 'Đã cập nhật trạng thái thanh toán.');
    }

    private function collectCod(Order $order, int $actor, ?string $note = null): void
    {
        $order->update(['payment_status' => 'paid']);
        OrderStatusHistory::create([
            'order_id' => $order->id, 'changed_by_admin_id' => $actor,
            'from_status' => $order->status, 'to_status' => $order->status,
            'note' => '[Payment] unpaid → paid • COD '.$order->total.' đ'.($note ? ' - '.$note : ''),
        ]);
    }
}
