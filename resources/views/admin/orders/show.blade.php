{{-- Mẫu giao diện chi tiết đơn hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Đơn ' . $order->order_number)
@section ('title', 'Chi tiết đơn hàng')

@section ('content')
{{-- ==================== HEADER ==================== --}}
<div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 mb-3 sm:mb-4">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2 sm:gap-3">
        <div>
            <h1 class="font-bold font-mono text-indigo-700 text-base sm:text-xl">
                {{ $order->order_number }}
            </h1>
            <p class="text-gray-500 mt-1 text-xs sm:text-sm">
                Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}
                @if ($order->placed_at)
                · Ghi nhận: {{ $order->placed_at->format('d/m/Y H:i') }}
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2 sm:gap-3">
            @php
            $statusColors = [
            'pending' => 'bg-yellow-300 text-ink',
            'confirmed' => 'bg-orange-100 text-orange-800',
            'shipping' => 'bg-orange-400 text-ink',
            'completed' => 'bg-neutral-800 text-white',
            'cancelled' => 'bg-red-600 text-white',
            ];
            $payColors = [
            'unpaid' => 'bg-white text-gray-600 ring-1 ring-inset ring-gray-300',
            'paid' => 'bg-white text-indigo-700 ring-1 ring-inset ring-indigo-600',
            'refunded' => 'bg-yellow-50 text-ink ring-1 ring-inset ring-yellow-500',
            ];
            @endphp
            <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank"
                class="ml-3 text-indigo-600 hover:text-indigo-800 text-xs sm:text-sm">
                🖨 In hóa đơn
            </a>
            <x-admin.badge class="{{ $statusColors[$order->status] ?? 'bg-gray-100 text-gray-700' }}">
                {{ $statuses[$order->status] ?? $order->status }}
            </x-admin.badge>
            <x-admin.badge class="{{ $payColors[$order->payment_status] ?? 'bg-gray-100 text-gray-700' }}">
                {{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}
            </x-admin.badge>
            <x-admin.back-button :href="route('admin.orders.index')" />
        </div>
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
            <h2 class="font-semibold mb-3">Thông tin người nhận</h2>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-2 text-xs sm:text-sm">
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
                <div>
                    <dt class="text-gray-500">Email</dt>
                    <dd class="font-medium">
                        {{ $order->recipient_email ?? '-' }}
                    </dd>
                </div>
                <div>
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
                <div class="md:col-span-2">
                    <dt class="text-gray-500">Địa chỉ giao hàng</dt>
                    <dd class="font-medium">
                        {{ $order->shipping_address }}
                    </dd>
                </div>
                @if ($order->note)
                <div class="md:col-span-2">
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
            <div class="px-5 py-4 border-b">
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
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($order->items as $item)
                    <tr
                        class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                                class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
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
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500 text-xs sm:text-sm">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span>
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
                    class="block space-y-3 p-1 md:space-y-0 md:p-0 bg-gray-50 md:table-footer-group text-xs sm:text-sm">
                    <tr
                        class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td colspan="4"
                            class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right text-gray-600">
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
                        class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td colspan="4"
                            class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right text-red-600">
                            Giảm giá
                            @if ($order->coupon_code) ({{ $order->coupon_code }}) @endif
                            :
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right text-red-600">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giảm giá</span>
                            -{{ number_format($order->discount_amount, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    @endif
                    <tr
                        class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td colspan="4"
                            class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right text-gray-600">
                            Phí vận chuyển
                            @if ($order->shipping_rate_name)
                            <span class="text-xs sm:text-sm">({{ $order->shipping_rate_name }})</span>
                            @endif
                            :
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Phí vận chuyển (
                                )</span>
                            {{ number_format($order->shipping_fee, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    <tr
                        class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:border-t">
                        <td colspan="4"
                            class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-semibold">
                            Tổng cộng:
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-bold text-indigo-700 text-xs sm:text-sm">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng cộng</span>
                            {{ number_format($order->total, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                </tfoot>
            </x-admin.table>
        </div>

        {{-- Vận chuyển + thanh toán --}}
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="font-semibold mb-3">Vận chuyển & Thanh toán</h2>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-2 text-xs sm:text-sm">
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
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="font-semibold mb-3">Cập nhật trạng thái</h2>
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
                @error ('to_status')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
                <p class="mb-3 text-gray-500 text-xs sm:text-sm">
                    Trạng thái đơn hàng phải đi theo thứ tự: Chờ xử lý → Đã xác nhận → Đang giao → Hoàn thành. Có thể
                    hủy đơn ở bất kỳ bước nào.
                </p>

                <div x-show="toStatus === 'shipping'" x-cloak class="mb-3" style="display: none">
                    <x-admin.label for="warehouse-id" class="block font-medium mb-1 text-xs sm:text-sm">Kho xuất hàng
                    </x-admin.label>
                    <x-admin.select id="warehouse-id" name="warehouse_id"
                        x-bind:required="toStatus === 'shipping' && @js($order->status !== 'shipping')"
                        class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">
                        <option value="">Chọn kho</option>
                        @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected ((string) old('warehouse_id')===(string)
                            $warehouse->id)
                            >
                            {{ $warehouse->name }} ({{ $warehouse->code }})
                        </option>
                        @endforeach
                    </x-admin.select>
                    @if ($warehouses->isEmpty())
                    <p class="text-red-600 mt-1 text-xs sm:text-sm">
                        Chưa có kho nào đang hoạt động.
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
        </div>

        {{-- Form đổi payment status --}}
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="font-semibold mb-3">Cập nhật thanh toán</h2>
            @can('order.refund')
            <form method="POST" action="{{ route('admin.orders.updatePaymentStatus', $order) }}">
                @csrf
                @method ('PATCH')

                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Trạng thái thanh toán</x-admin.label>
                <x-admin.select name="payment_status"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 mb-3 text-sm">
                    @foreach ($paymentStatuses as $key => $label)
                    <option value="{{ $key }}" @disabled ($key==='refunded' && $order->payment_status === 'unpaid')
                        @selected ($order->payment_status === $key)
                        >
                        {{ $label }}
                        @if ($order->payment_status === $key)
                        (hiện tại)
                        @endif
                    </option>
                    @endforeach
                </x-admin.select>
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
                    Cập nhật thanh toán
                </button>
            </form>
            @else
            <div class="text-gray-500 italic text-xs sm:text-sm">
                Chỉ admin có quyền đổi trạng thái thanh toán.<br />
                Hiện tại:
                <strong
                    class="not-italic text-gray-800">{{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}</strong>
            </div>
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