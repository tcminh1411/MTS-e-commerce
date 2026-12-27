{{-- Chi tiết yêu cầu trả hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Chi tiết yêu cầu trả hàng #' . $return->id)
@section ('title', 'Chi tiết yêu cầu trả hàng')

@section ('content')
<x-admin.form-page title="Chi tiết đổi trả" :back-url="route('admin.orders.returns.index')" wide>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">


        @php
        $statusColors = [
        'pending' => 'bg-yellow-300 text-ink',
        'approved' => 'bg-orange-100 text-orange-800',
        'rejected' => 'bg-red-600 text-white',
        'refunded' => 'bg-neutral-800 text-white',
        ];
        $st = $statusColors[$return->status] ?? 'bg-gray-100 text-gray-700';
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-2 sm:gap-4">
            {{-- LEFT: order + reason --}}
            <div class="lg:col-span-2 space-y-3 sm:space-y-6">
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <div
                        class="flex mb-3 flex-col-reverse gap-2 justify-between sm:flex-row sm:items-center sm:justify-between">
                        <h2 class="font-semibold">Đơn hàng yêu cầu</h2>
                        <x-admin.badge class="admin-status {{ $st }}">{{ $statuses[$return->status] ?? $return->status }}
                        </x-admin.badge>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-2 gap-2 sm:gap-3 text-xs sm:text-sm">
                        <div>
                            <div class="text-gray-500 text-xs sm:text-sm">Mã đơn</div>
                            <a href="{{ route('admin.orders.show', $return->order) }}"
                                class="font-mono text-indigo-600 hover:underline">
                                {{ $return->order->order_number }}
                            </a>
                        </div>
                        <div>
                            <div class="text-gray-500 text-xs sm:text-sm">Tổng tiền</div>
                            <div class="font-medium">
                                {{ number_format($return->order->total, 0, ',', '.') }} ₫
                            </div>
                        </div>
                        <div>
                            <div class="text-gray-500 text-xs sm:text-sm">Khách hàng</div>
                            <div class="font-medium">
                                {{ $return->user?->full_name ?? 'Guest' }}
                            </div>
                            <div class="text-gray-500 text-xs sm:text-sm">
                                {{ $return->user?->email ?? '-' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-gray-500 text-xs sm:text-sm">Ngày đặt</div>
                            <div>
                                {{ $return->order->placed_at?->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t">
                        <h3 class="font-medium mb-2 text-base sm:text-xl">Sản phẩm trong đơn</h3>
                        <x-admin.table class="w-full text-xs sm:text-sm">
                            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                                @foreach ($return->order->items as $item)
                                <tr
                                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                                    <td
                                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản
                                            phẩm</span>
                                        {{ $item->product_name }}
                                        @if ($item->variant_name)
                                        <span class="text-gray-500">({{ $item->variant_name }})</span>
                                        @endif
                                    </td>
                                    <td
                                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số
                                            lượng</span>
                                        x{{ $item->quantity }}
                                    </td>
                                    <td
                                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap">
                                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thành
                                            tiền</span>
                                        {{ number_format($item->line_total, 0, ',', '.') }} ₫
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </x-admin.table>
                    </div>
                </div>

                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3">Lý do yêu cầu</h2>
                    <p class="whitespace-pre-wrap text-xs sm:text-sm">{{ $return->reason }}</p>
                    <div class="text-gray-500 mt-3 text-xs sm:text-sm">
                        Gửi lúc: {{ $return->requested_at?->format('d/m/Y H:i') }}
                    </div>
                </div>

                @if ($return->admin_note)
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3">Phản hồi của shop</h2>
                    <p class="whitespace-pre-wrap text-xs sm:text-sm">{{ $return->admin_note }}</p>
                    @if ($return->processedBy)
                    <div class="text-gray-500 mt-3 text-xs sm:text-sm">
                        Xử lý bởi: {{ $return->processedBy->full_name }}
                        @if ($return->processed_at) -{{ $return->processed_at->format('d/m/Y H:i') }} @endif
                    </div>
                    @endif
                </div>
                @endif
            </div>

            {{-- RIGHT: actions --}}
            <div class="space-y-3 sm:space-y-6">
                @if ($return->refund_amount)
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3">Thông tin hoàn tiền</h2>
                    <div class="space-y-1 text-xs sm:text-sm">
                        <div>
                            <span class="text-gray-500">Số tiền:</span>
                            <span
                                class="font-medium text-green-700">{{ number_format($return->refund_amount, 0, ',', '.') }}
                                ₫</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Hình thức:</span>
                            {{ $refundMethods[$return->refund_method] ?? $return->refund_method }}
                        </div>
                        @if ($return->refunded_at)
                        <div>
                            <span class="text-gray-500">Đã hoàn lúc:</span>
                            {{ $return->refunded_at->format('d/m/Y H:i') }}
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                @if ($return->status === 'pending')
                {{-- APPROVE --}}
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="mb-3 flex items-center gap-1.5 font-semibold text-green-700">
                        <x-icon name="check" class="h-5 w-5" /> Chấp nhận
                    </h2>
                    <form method="POST" action="{{ route('admin.orders.returns.approve', $return) }}" class="space-y-3">
                        @csrf
                        @method ('PATCH')

                        <div>
                            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Số tiền hoàn
                                (₫) *</x-admin.label>
                            <x-admin.input type="number" name="refund_amount"
                                value="{{ old('refund_amount', $return->order->total) }}" min="1"
                                max="{{ $return->order->total }}" required
                                class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" />
                            @error ('refund_amount')
                            <div class="text-red-600 mt-1 text-xs sm:text-sm">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>

                        <div>
                            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Hình thức *
                            </x-admin.label>
                            <x-admin.select name="refund_method"
                                class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" required>
                                @foreach ($refundMethods as $k => $v)
                                <option value="{{ $k }}" @selected (old('refund_method')===$k)>
                                    {{ $v }}
                                </option>
                                @endforeach
                            </x-admin.select>
                            @error ('refund_method')
                            <div class="text-red-600 mt-1 text-xs sm:text-sm">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>

                        <div>
                            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Ghi chú (tuỳ
                                chọn)</x-admin.label>
                            <textarea name="admin_note" rows="2" maxlength="1000"
                                class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">{{ old('admin_note') }}</textarea>
                        </div>

                        <button type="submit"
                            class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg sm:rounded-xl text-xs sm:text-sm min-h-10 sm:w-auto">
                            Chấp nhận
                        </button>
                    </form>
                </div>

                {{-- REJECT --}}
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3 text-red-700">✘ Từ chối</h2>
                    <form method="POST" action="{{ route('admin.orders.returns.reject', $return) }}" class="space-y-3">
                        @csrf
                        @method ('PATCH')

                        <div>
                            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Lý do từ chối
                                *</x-admin.label>
                            <textarea name="admin_note" rows="3" required minlength="5" maxlength="1000"
                                class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">{{ old('admin_note') }}</textarea>
                            @error ('admin_note')
                            <div class="text-red-600 mt-1 text-xs sm:text-sm">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>

                        <button type="submit"
                            class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg sm:rounded-xl text-xs sm:text-sm min-h-10 sm:w-auto">
                            Từ chối
                        </button>
                    </form>
                </div>
                @endif

                @if ($return->status === 'approved')
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3 text-blue-700">
                        Đánh dấu đã hoàn tiền
                    </h2>
                    @if (in_array($return->order->payment_status, ['paid', 'partially_refunded']))
                    <p class="text-gray-500 mb-3 text-xs sm:text-sm">Sau khi chuyển khoản / hoàn tiền mặt cho khách, bấm
                        nút dưới
                        để đánh dấu đơn đã hoàn.</p>
                    <form method="POST" action="{{ route('admin.orders.returns.markRefunded', $return) }}">
                        <label class="my-3 flex gap-2 text-sm">
                            <input type="checkbox" name="returned_to_stock" value="1">
                            Đã nhận đủ hàng đạt điều kiện nhập kho. Bỏ chọn nếu chỉ hoàn tiền hoặc hàng thiếu, hỏng.
                        </label>
                        @csrf
                        @method ('PATCH')
                        <button type="submit"
                            class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg sm:rounded-xl text-xs sm:text-sm min-h-10 sm:w-auto">
                            Đã hoàn tiền
                        </button>
                    </form>
                    @else
                    <p class="text-red-600 mb-3 text-xs sm:text-sm">
                        Không thể hoàn tiền vì đơn hàng chưa thanh toán.
                    </p>
                    <button type="button" disabled
                        class="w-full px-4 py-2 bg-gray-300 text-gray-500 rounded-lg sm:rounded-xl text-xs sm:text-sm min-h-10 sm:w-auto cursor-not-allowed">
                        Đã hoàn tiền
                    </button>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</x-admin.form-page>
@endsection