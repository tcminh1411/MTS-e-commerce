{{-- Mẫu giao diện danh sách đơn hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Đơn hàng')
@section ('title', 'Đơn hàng')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách đơn hàng
            <span class="text-gray-500">({{ $orders->total() }})</span>
        </h2>
    </div>

    {{-- ==================== FILTER ==================== --}}
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow">
        <form method="GET" action="{{ route('admin.orders.index') }}"
            class="grid grid-cols-1 gap-2 sm:grid-cols-3 sm:gap-3 2xl:grid-cols-6">
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Trạng thái đơn</x-admin.label>
                <x-admin.select name="status" class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">
                    <option value="">Tất cả</option>
                    @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected (($filters['status'] ?? '' )===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Thanh toán</x-admin.label>
                <x-admin.select name="payment_status" class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">
                    <option value="">Tất cả</option>
                    @foreach ($paymentStatuses as $key => $label)
                    <option value="{{ $key }}" @selected (($filters['payment_status'] ?? '' )===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
                <x-admin.input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Mã đơn / SĐT / Tên / Email" class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" />
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Từ ngày</x-admin.label>
                <x-admin.input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" />
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Đến ngày</x-admin.label>
                <x-admin.input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" />
            </div>

            <div class="flex items-end">
                <button type="submit"
                    class="w-full px-3 py-1.5 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 sm:w-auto">
                    Lọc
                </button>
            </div>
        </form>

        @if (array_filter($filters ?? []))
        <div class="mt-2 text-xs sm:text-sm">
            <a href="{{ route('admin.orders.index') }}" class="text-indigo-600 hover:underline">✕ Xoá bộ lọc</a>
        </div>
        @endif
    </div>

    {{-- ==================== TABLE ==================== --}}
    <div class="overflow-visible bg-transparent">
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Mã đơn</th>
                        <th class="px-4 py-3 text-left">Khách hàng</th>
                        <th class="px-4 py-3 text-right">Tổng tiền</th>
                        <th class="px-4 py-3 text-center">Trạng thái</th>
                        <th class="px-4 py-3 text-center">Thanh toán</th>
                        <th class="px-4 py-3 text-center">Ngày tạo</th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @forelse ($orders as $o)
                    <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono font-medium text-indigo-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã đơn</span>
                            {{ $o->order_number }}
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Khách hàng</span>
                            <div class="font-medium">
                                {{ $o->recipient_name }}
                            </div>
                            <div class="text-gray-500 text-xs sm:text-sm">
                                {{ $o->recipient_phone }}
                            </div>
                            @if ($o->user)
                            <div class="text-gray-400 text-xs sm:text-sm">
                                TK: {{ $o->user->email }}
                            </div>
                            @else
                            <div class="text-gray-400 text-xs sm:text-sm">
                                Khách vãng lai
                            </div>
                            @endif
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng tiền</span>
                            {{ number_format($o->total, 0, ',', '.') }} ₫
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                            @php
                            $statusColors = [
                            'pending' => 'bg-yellow-100 text-yellow-800',
                            'confirmed' => 'bg-blue-100 text-blue-800',
                            'shipping' => 'bg-indigo-100 text-indigo-800',
                            'completed' => 'bg-green-100 text-green-800',
                            'cancelled' => 'bg-red-100 text-red-800',
                            ];
                            @endphp
                            <span
                                class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $statusColors[$o->status] ?? 'bg-gray-100 text-gray-700' }} text-xs sm:text-sm">
                                {{ $statuses[$o->status] ?? $o->status }}
                            </span>
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thanh toán</span>
                            @php
                            $payColors = [
                            'unpaid' => 'bg-gray-100 text-gray-700',
                            'paid' => 'bg-green-100 text-green-800',
                            'refunded' => 'bg-orange-100 text-orange-800',
                            ];
                            @endphp
                            <span
                                class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $payColors[$o->payment_status] ?? 'bg-gray-100 text-gray-700' }} text-xs sm:text-sm">
                                {{ $paymentStatuses[$o->payment_status] ?? $o->payment_status }}
                            </span>
                            <div class="text-gray-500 mt-1 uppercase text-xs sm:text-sm">
                                {{ $o->payment_method }}
                            </div>
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500 text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày tạo</span>
                            {{ $o->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                            <x-admin.action-button :href="route('admin.orders.show', $o)" label="Xem"
                                icon="view" icon-only />
                        </div></td>
                    </tr>
                    @empty
                    <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td colspan="7" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-400">
                            Chưa có đơn hàng nào.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>
    </div>

    @if ($orders->hasPages())
    <div><div class="max-w-full overflow-x-auto">{{ $orders->links() }}</div></div>
    @endif
</div>
@endsection