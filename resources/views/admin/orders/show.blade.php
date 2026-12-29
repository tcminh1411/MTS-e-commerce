@extends ('layouts.admin')
@section ('page_title', 'Đơn ' . $order->order_number)
@section ('title', 'Chi tiết đơn hàng')

@section ('content')
@if ($order->payment_method === 'vnpay')
    @foreach ($order->payments()->latest('id')->get() as $transaction)
        <div class="mb-2 break-words rounded-lg bg-white p-3 text-sm">
            @if ($transaction->status === 'review')
                <strong class="text-red-700">Đã thu tiền, cần đối soát</strong>
            @endif
            VNPay • {{ $transaction->reference }} • {{ number_format($transaction->amount, 0, ',', '.') }} đ
            • {{ $transaction->status }} • Mã VNPay {{ $transaction->gateway_number ?? '—' }}
            • {{ $transaction->received_at ?? $transaction->created_at }}
        </div>
    @endforeach
@endif
{{-- ==================== HEADER ==================== --}}
<div class="mb-3 rounded-lg bg-white p-3 shadow-sm sm:mb-4 sm:rounded-xl sm:p-4">

    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-bold font-mono text-indigo-700 text-base sm:text-xl">
                {{ $order->order_number }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm">
                Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}
                @if ($order->placed_at)
                · Ghi nhận: {{ $order->placed_at->format('d/m/Y H:i') }}
                @endif
            </p>
        </div>
        <div class="hidden items-center gap-3 md:flex">
            <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank"
                class="text-xs text-indigo-600 hover:text-indigo-800 sm:text-sm">
                🖨 In hóa đơn
            </a>
            <x-admin.order-status :value="$order->status" :labels="$statuses" />
            <x-admin.order-status :value="$order->payment_status" :labels="$paymentStatuses" />
            <x-admin.back-button :href="route('admin.orders.index')" />
        </div>
    </div>

    <div class="mt-3 grid w-full grid-cols-3 gap-2 md:hidden">
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank"
            class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-2 text-xs font-semibold text-gray-800 shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50 hover:text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2m-12 0h12v4H6v-4Z" />
            </svg>
            <span>In hóa đơn</span>
        </a>

        <x-admin.order-status :value="$order->status" :labels="$statuses" href="#order-status" />

        <x-admin.order-status :value="$order->payment_status" :labels="$paymentStatuses" href="#order-payment" />
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-2 sm:gap-4">
    {{-- ==================== CỘT TRÁI (2/3) ==================== --}}
    <div class="lg:col-span-2 space-y-3 sm:space-y-6">
        @if ($itemsMissingVariant->isNotEmpty())
        <div
            class="rounded-lg sm:rounded-xl border border-amber-300 bg-amber-50 p-3 sm:p-4 text-amber-900 text-xs sm:text-sm">
            <p class="font-semibold">
                Không thể giao đơn vì sản phẩm chưa được liên kết với biến thể hợp lệ để quản lý tồn kho:
            </p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($itemsMissingVariant as $productName)
                <li>{{ $productName }}</li>
                @endforeach
            </ul>
            <p class="mt-2">
                Đơn cần có biến thể hợp lệ được liên kết trước khi chọn kho xuất.
            </p>
        </div>
        @endif

        {{-- Thông tin khách hàng --}}
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="mb-2 font-semibold sm:mb-3">Thông tin người nhận</h2>
            <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs sm:text-sm md:grid-cols-2 md:gap-x-6">
                <div>
                    <dt class="text-gray-500">Họ tên</dt>
                    <dd class="font-medium">
                        {{ $order->recipient_name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Số điện thoại</dt>
                    <dd class="font-medium">
                        {{ $order->recipient_phone }}
                    </dd>
                </div>
                <div class="block">
                    <dt class="text-gray-500">Email</dt>
                    <dd class="font-medium">
                        {{ $order->recipient_email ?? '-' }}
                    </dd>
                </div>
                <div class="block">
                    <dt class="text-gray-500">Tài khoản</dt>
                    <dd class="font-medium">
                        @if ($order->user)
                        {{ $order->user->full_name }}
                        <span class="text-gray-400">({{ $order->user->email }})</span>
                        @else
                        Khách vãng lai
                        @endif
                    </dd>
                </div>
                <div class="col-span-2 md:col-span-2">
                    <dt class="text-gray-500">Địa chỉ giao hàng</dt>
                    <dd class="font-medium">
                        {{ $order->shipping_address }}
                    </dd>
                </div>
                @if ($order->note)
                <div class="col-span-2 md:col-span-2">
                    <dt class="text-gray-500">Ghi chú</dt>
                    <dd class="italic text-gray-700">
                        {{ $order->note }}
                    </dd>
                </div>
                @endif
            </dl>
        </div>

        {{-- Sản phẩm --}}
        <div class="overflow-visible bg-transparent">
            <div class="px-1 py-2 sm:px-5 sm:py-4 md:border-b">
                <h2 class="font-semibold">
                    Sản phẩm ({{ $order->items->count() }})
                </h2>
            </div>
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Sản phẩm</th>
                        <th class="px-4 py-3 text-left">SKU</th>
                        <th class="px-4 py-3 text-right">Đơn giá</th>
                        <th class="px-4 py-3 text-center">SL</th>
                        <th class="px-4 py-3 text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="block space-y-2 p-0 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($order->items as $item)
                    <tr
                        class="grid grid-cols-3 gap-x-2 gap-y-2 rounded-lg border border-gray-200 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td
                            class="col-span-3 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                            <img src="{{ $item->product?->thumbnailFor($item->variant) ?? asset('images/product-placeholder.svg') }}"
                                alt="" loading="lazy" class="float-left mr-2 mb-1 h-12 w-12 rounded-lg border border-gray-100 bg-white object-contain" />
                            <div class="font-medium">
                                {{ $item->product_name }}
                            </div>
                            @if ($item->variant_name)
                            <div class="text-gray-500 text-xs sm:text-sm">
                                Phân loại: {{ $item->variant_name }}
                            </div>
                            @endif
                        </td>
                        <td
                            class="hidden md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500 text-xs sm:text-sm">
                            <span class="mb-1 hidden text-gray-500 md:block text-xs sm:text-sm">SKU</span>
                            {{ $item->sku ?? '-' }}
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Đơn giá</span>
                            {{ number_format($item->unit_price, 0, ',', '.') }} ₫
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SL</span>
                            {{ $item->quantity }}
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-medium">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thành tiền</span>
                            {{ number_format($item->line_total, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot
                    class="order-summary-tfoot block space-y-1 p-0 md:space-y-0 md:p-0 bg-gray-50 md:table-footer-group text-xs sm:text-sm">
                    <tr
                        class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-3 py-2 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                        <td colspan="4" class="hidden md:table-cell md:px-4 md:py-3 md:text-right text-gray-600">
                            Tạm tính:
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tạm tính</span>
                            {{ number_format($order->subtotal, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    @if ($order->discount_amount > 0)
                    <tr
                        class="flex items-center justify-between rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                        <td colspan="4" class="hidden md:table-cell md:px-4 md:py-3 md:text-right text-red-600">
                            Giảm giá
                            @if ($order->coupon_code) ({{ $order->coupon_code }}) @endif
                            :
                        </td>
                        <td
                            class="flex w-full items-center justify-between px-0 py-0 text-red-600 md:table-cell md:w-auto md:px-4 md:py-3 md:text-right">
                            <span class="text-gray-500 md:hidden text-xs sm:text-sm">Giảm giá</span>
                            -{{ number_format($order->discount_amount, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    @endif
                    <tr
                        class="flex items-center justify-between rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                        <td colspan="4" class="hidden md:table-cell md:px-4 md:py-3 md:text-right text-gray-600">
                            Phí vận chuyển
                            @if ($order->shipping_rate_name)
                            <span class="text-xs sm:text-sm">({{ $order->shipping_rate_name }})</span>
                            @endif
                            :
                        </td>
                        <td
                            class="flex w-full items-center justify-between px-0 py-0 md:table-cell md:w-auto md:px-4 md:py-3 md:text-right">
                            <span class="text-gray-500 md:hidden text-xs sm:text-sm">Phí vận chuyển</span>
                            {{ number_format($order->shipping_fee, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    <tr
                        class="flex items-center justify-between rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none md:border-t">
                        <td colspan="4" class="hidden md:table-cell md:px-4 md:py-3 md:text-right font-semibold">
                            Tổng cộng
                        </td>
                        <td
                            class="flex w-full items-center justify-between px-0 py-0 font-bold text-indigo-700 text-xs sm:text-sm md:table-cell md:w-auto md:px-4 md:py-3 md:text-right">
                            <span class="text-gray-500 md:hidden text-xs sm:text-sm">Tổng cộng</span>
                            {{ number_format($order->total, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                </tfoot>
            </x-admin.table>
        </div>

        {{-- Vận chuyển + thanh toán --}}
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="font-semibold mb-3">Vận chuyển & Thanh toán</h2>
            <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs sm:text-sm md:grid-cols-2 md:gap-x-6">
                <div>
                    <dt class="text-gray-500">Khu vực</dt>
                    <dd class="font-medium">
                        {{ $order->shippingZone?->name ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Phương thức vận chuyển</dt>
                    <dd class="font-medium">
                        {{ $order->shipping_rate_name ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Phương thức thanh toán</dt>
                    <dd class="font-medium uppercase">
                        {{ $order->payment_method }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Trạng thái thanh toán</dt>
                    <dd class="font-medium">
                        {{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- ==================== CỘT PHẢI (1/3) ==================== --}}
    <div class="space-y-3 sm:space-y-6">
        {{-- Form đổi trạng thái --}}
        <div id="order-status" class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 scroll-mt-16">
            <h2 class="font-semibold mb-3">Cập nhật trạng thái</h2>
            @if ($stockException)
                <p role="alert" class="mb-3 text-sm text-amber-700">Không thể hủy vì còn hàng đã xuất kho. Hãy kiểm tra lịch sử tồn kho và xử lý ngoại lệ.</p>
            @endif
            @if (count($availableStatuses) > 1)
            <form method="POST" action="{{ route('admin.orders.updateStatus', $order) }}"
                x-data="{ toStatus: @js(old('to_status', $order->status)) }">
                @csrf
                @method ('PATCH')

                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Trạng thái mới</x-admin.label>
                <x-admin.select name="to_status" x-model="toStatus"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 mb-3 text-sm">
                    @foreach ($availableStatuses as $key => $label)
                    <option value="{{ $key }}" @selected ($order->status === $key)
                        >
                        {{ $label }}
                        @if ($order->status === $key) (hiện tại)@endif
                    </option>
                    @endforeach
                </x-admin.select>
                <div x-show="toStatus === 'cancelled'" x-cloak class="mb-3" style="display:none">
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Lý do hủy (bắt buộc)</x-admin.label>
                    <textarea name="cancellation_reason" minlength="5" maxlength="1000" x-bind:required="toStatus === 'cancelled'"
                        class="w-full border rounded-lg px-3 py-2 text-sm" rows="3">{{ old('cancellation_reason') }}</textarea>
                    @error('cancellation_reason') <x-admin.error>{{ $message }}</x-admin.error> @enderror
                    @if ($order->status === 'shipping')
                    <label class="mt-3 flex gap-2 text-sm">
                        <input type="checkbox" name="returned_to_stock" value="1" x-bind:required="toStatus === 'cancelled'" :disabled="toStatus !== 'cancelled'">
                        Đã nhận đủ hàng và hàng đủ điều kiện nhập lại kho xuất
                    </label>
                    @error('returned_to_stock') <x-admin.error>{{ $message }}</x-admin.error> @enderror
                    @endif
                </div>
                @if ($order->status === 'shipping' && $order->canCollectCod() && auth()->user()->can('order.refund') && isset($availableStatuses['completed']))
                <label x-show="toStatus === 'completed'" x-cloak class="mb-3 flex gap-2 text-sm">
                    <input type="checkbox" name="collect_cod" value="1" :disabled="toStatus !== 'completed'">
                    Tôi đã thu đủ {{ number_format($order->total, 0, ',', '.') }} ₫ COD và xác nhận hoàn thành đơn
                </label>
                @endif
                @error ('to_status')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
                <p class="mb-3 hidden text-gray-500 text-xs sm:text-sm md:block">
                    Trạng thái đơn hàng phải đi theo thứ tự: Chờ xử lý → Đã xác nhận → Đang giao → Hoàn thành. Có thể
                    hủy đơn trước khi hoàn thành.
                </p>

                <div x-show="toStatus === 'shipping'" x-cloak class="mb-3" style="display: none">
                    <x-admin.label for="warehouse-id" class="block font-medium mb-1 text-xs sm:text-sm">Kho xuất hàng
                    </x-admin.label>
                    <x-admin.select id="warehouse-id" name="warehouse_id"
                        x-bind:required="toStatus === 'shipping' && @js($order->status !== 'shipping')"
                        class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">
                        <option value="">Chọn kho</option>
                        @foreach ($warehouses as $warehouse)
                        @php
                        $available = in_array($warehouse->id, $availableWarehouseIds, true);
                        @endphp
                        <option value="{{ $warehouse->id }}" @disabled(! $available) @selected($available && (string)
                            old('warehouse_id', $heldWarehouseId)===(string) $warehouse->id)
                            class="disabled:text-gray-400">
                            {{ $warehouse->name }} ({{ $warehouse->code }}){{ $heldWarehouseId === $warehouse->id ? ' — Đã giữ hàng' : '' }}{{ $available ? '' : ' — Không đủ hàng' }}
                        </option>
                        @endforeach
                    </x-admin.select>
                    @if ($warehouses->isEmpty())
                    <p class="text-red-600 mt-1 text-xs sm:text-sm">
                        Chưa có kho nào đang hoạt động.
                    </p>
                    @elseif (empty($availableWarehouseIds) && $itemsMissingVariant->isEmpty())
                    <p role="status" class="mt-1 text-xs text-amber-700 sm:text-sm">
                        Không có kho nào đủ hàng cho toàn bộ đơn này.
                    </p>
                    @endif
                    @error ('warehouse_id')
                    <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                    @enderror
                </div>

                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Ghi chú (tuỳ chọn)</x-admin.label>
                <textarea name="note" rows="3" maxlength="500"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 mb-3 text-sm"
                    placeholder="VD: Đã gọi xác nhận với khách...">{{ old('note') }}</textarea>
                @error ('note')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror

                <button type="submit"
                    class="w-full px-3 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 sm:w-auto">
                    Cập nhật
                </button>
            </form>
            @else
            <p>{{ $statuses[$order->status] ?? $order->status }}</p>
            @endif
        </div>

        {{-- Form đổi payment status --}}
        <div id="order-payment" class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 scroll-mt-16">
            <h2 class="font-semibold mb-3">Thanh toán và hoàn tiền</h2>
            <p class="mb-2 text-sm">{{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}</p>
            @if ($order->awaitingCod())
                <p class="mb-2 text-sm text-amber-700">Chờ đối soát COD</p>
            @endif
            @can('order.refund')
            @if ($order->canCollectCod())
            <form method="POST" action="{{ route('admin.orders.updatePaymentStatus', $order) }}">
                @csrf
                @method ('PATCH')

                <input type="hidden" name="payment_status" value="paid">
                @error ('payment_status')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror

                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Ghi chú (tuỳ chọn)</x-admin.label>
                <textarea name="note" rows="2" maxlength="500"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 mb-3 text-sm"
                    placeholder="VD: Đã nhận tiền COD từ shipper...">{{ old('note') }}</textarea>
                @error ('note')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror

                <button type="submit"
                    class="w-full px-3 py-2 rounded-lg sm:rounded-xl bg-green-600 text-white hover:bg-green-700 text-xs sm:text-sm min-h-10 sm:w-auto">
                    Xác nhận đã thu đủ tiền COD
                </button>
            </form>
            @endif
            @foreach ($refunds as $refund)
                <p class="my-2 break-words text-sm">{{ $refund->created_at }} · {{ $refund->reference }} · {{ number_format($refund->amount, 0, ',', '.') }} ₫ · {{ $refund->note }}</p>
            @endforeach
            @if (in_array($order->status, ['completed', 'cancelled']) && in_array($order->payment_status, ['paid', 'partially_refunded']))
                @if ($order->returnRequest?->status === 'approved')
                    <a class="text-indigo-700 underline" href="{{ route('admin.orders.returns.show', $order->returnRequest) }}">Xử lý yêu cầu trả hàng đã duyệt</a>
                @else
                    <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="space-y-3 text-sm">
                        @csrf
                        <p>Ghi nhận hoàn tiền riêng, không nhập kho. Còn có thể hoàn {{ number_format($order->total - $refunds->sum('amount'), 0, ',', '.') }} ₫.</p>
                        <label class="block">Số tiền (₫)
                            <input class="w-full rounded-lg border p-2" name="amount" type="number" min="1" max="{{ $order->total - $refunds->sum('amount') }}" required>
                        </label>
                        <label class="block">Mã giao dịch hoặc phiếu chi
                            <input class="w-full rounded-lg border p-2" name="reference" maxlength="90" required>
                        </label>
                        <label class="block">Lý do hoàn tiền
                            <textarea class="w-full rounded-lg border p-2" name="reason" maxlength="500" required></textarea>
                        </label>
                        <label class="flex gap-2"><input type="checkbox" name="confirmed" value="1" required> Tôi đã hoàn số tiền trên cho khách</label>
                        @foreach (['amount', 'reference', 'reason', 'confirmed'] as $field)
                            @error($field) <x-admin.error>{{ $message }}</x-admin.error> @enderror
                        @endforeach
                        <button class="min-h-10 rounded-lg bg-indigo-700 px-3 py-2 text-white">Ghi nhận hoàn tiền</button>
                    </form>
                @endif
            @endif
            @endcan
        </div>

        {{-- Timeline status --}}
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="font-semibold mb-3">Lịch sử trạng thái</h2>
            <ol class="relative border-l border-gray-200 ml-2 space-y-3 sm:space-y-6">
                @forelse ($order->statusHistory as $h)
                @php $isPayment = str_starts_with($h->note ?? '', '[Payment]'); @endphp
                <li class="ml-4">
                    <span
                        class="absolute -left-1.5 mt-1.5 w-3 h-3 rounded-full {{ $isPayment ? 'bg-green-500' : 'bg-indigo-500' }}"></span>
                    <div class="text-xs sm:text-sm">
                        @if ($isPayment)
                        <div class="font-medium text-green-700">
                            💳 Thanh toán
                        </div>
                        @else
                        <div class="font-medium">
                            @if ($h->from_status)
                            <span>{{ $statuses[$h->from_status] ?? $h->from_status }}</span>
                            <x-icons.arrow direction="right" class="inline-block align-middle" />
                            @endif
                            <span class="text-indigo-700">{{ $statuses[$h->to_status] ?? $h->to_status }}</span>
                        </div>
                        @endif
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $h->created_at->format('d/m/Y H:i') }}
                            @if ($h->changedBy)
                            · {{ $h->changedBy->full_name }}
                            @endif
                        </div>
                        @if ($h->note)
                        <div
                            class="mt-1 {{ $isPayment ? 'text-green-700' : 'italic text-gray-600' }} text-xs sm:text-sm">
                            {{ $isPayment ? substr($h->note, 10) : $h->note }}
                        </div>
                        @endif
                    </div>
                </li>
                @empty
                <li class="ml-4 text-gray-400 text-xs sm:text-sm">
                    Chưa có lịch sử.
                </li>
                @endforelse
            </ol>
        </div>
    </div>
</div>

@endsection
