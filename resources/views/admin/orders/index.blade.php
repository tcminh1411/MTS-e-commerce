{{-- Mẫu giao diện danh sách đơn hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Đơn hàng')
@section ('title', 'Đơn hàng')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách đơn hàng" :count="$orders->total()" />

    {{-- ==================== FILTER ==================== --}}
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow">
        <form method="GET" action="{{ route('admin.orders.index') }}"
            class="grid grid-cols-2 items-end gap-2 sm:gap-3 sm:grid-cols-3 lg:grid-cols-8">
            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Trạng thái đơn
                </x-admin.label>
                <x-admin.select name="status" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                    <option value="">Tất cả</option>
                    @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected (($filters['status'] ?? '' )===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Thanh toán
                </x-admin.label>
                <x-admin.select name="payment_status"
                    class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                    <option value="">Tất cả</option>
                    @foreach ($paymentStatuses as $key => $label)
                    <option value="{{ $key }}" @selected (($filters['payment_status'] ?? '' )===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div class="min-w-0 col-span-2 sm:col-span-1 lg:col-span-2">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
                <x-admin.input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Mã đơn / SĐT / Tên / Email"
                    class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Từ ngày</x-admin.label>
                <x-admin.input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                    class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Đến ngày</x-admin.label>
                <x-admin.input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                    class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
            </div>
            <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2 col-span-2 sm:col-span-1 lg:col-span-2">
                <button type="submit"
                    class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                    Lọc
                </button>
                @if (request()->anyFilled(['status', 'payment_status', 'search', 'date_from', 'date_to']))
                    <a href="{{ route('admin.orders.index') }}"
                        class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                        Xóa lọc
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- ==================== TABLE ==================== --}}
    <div class="overflow-visible bg-transparent">
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">
                            <x-admin.sort-button label="Mã đơn" :column="0" />
                        </th>
                        <th class="px-4 py-3 text-left">
                            <x-admin.sort-button label="Khách hàng" :column="1" />
                        </th>
                        <th class="px-4 py-3 text-right">
                            <x-admin.sort-button label="Tổng tiền" :column="2" />
                        </th>
                        <th class="px-4 py-3 text-center">
                            <x-admin.sort-button label="Trạng thái" :column="3" />
                        </th>
                        <th class="px-4 py-3 text-center">
                            <x-admin.sort-button label="Thanh toán" :column="4" />
                        </th>
                        <th class="px-4 py-3 text-center">
                            <x-admin.sort-button label="Ngày tạo" :column="5" />
                        </th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="admin-mobile-list block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @forelse ($orders as $o)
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
                    <tr
                        class="admin-order-mobile-row grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td class="hidden md:table-cell md:min-w-0 px-4 py-3 font-mono font-medium text-indigo-700">
                            {{ $o->order_number }}
                        </td>
                        <td data-sort-value="{{ $o->recipient_name }}" class="hidden md:table-cell px-4 py-3">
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
                        <td data-sort-value="{{ $o->total }}"
                            class="hidden md:table-cell px-4 py-3 text-right font-medium">
                            {{ number_format($o->total, 0, ',', '.') }} ₫
                        </td>
                        <td data-sort-value="{{ $o->status }}" class="hidden md:table-cell px-4 py-3 text-center">
                            <span
                                class="inline-block w-32 px-2 py-0.5 text-center rounded-lg sm:rounded-xl {{ $statusColors[$o->status] ?? 'bg-gray-100 text-gray-700' }} text-xs sm:text-sm">
                                {{ $statuses[$o->status] ?? $o->status }}
                            </span>
                        </td>
                        <td data-sort-value="{{ $o->payment_status }}"
                            class="hidden md:table-cell px-4 py-3 text-center">
                            <span
                                class="inline-block w-32 px-2 py-0.5 text-center rounded-lg sm:rounded-xl {{ $payColors[$o->payment_status] ?? 'bg-gray-100 text-gray-700' }} text-xs sm:text-sm">
                                {{ $paymentStatuses[$o->payment_status] ?? $o->payment_status }}
                            </span>
                            <div class="text-gray-500 mt-1 uppercase text-xs sm:text-sm">
                                {{ $o->payment_method }}
                            </div>
                        </td>
                        <td data-sort-value="{{ $o->created_at?->format('Y-m-d H:i:s') }}"
                            class="hidden md:table-cell px-4 py-3 text-center text-gray-500 text-xs sm:text-sm">
                            {{ $o->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="hidden md:table-cell px-4 py-3 text-right whitespace-nowrap">
                            <div class="flex justify-end gap-1">
                                <x-admin.action-button :href="route('admin.orders.show', $o)" label="Xem" icon="view"
                                    icon-only />
                            </div>
                        </td>
                        <td class="admin-order-mobile-cell hidden md:hidden" colspan="7">
                            <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <a href="{{ route('admin.orders.show', $o) }}"
                                        class="min-w-0 truncate font-mono text-base font-bold text-indigo-700"
                                        title="{{ $o->order_number }}">
                                        {{ $o->order_number }}
                                    </a>
                                    <span
                                        class="w-28 shrink-0 truncate rounded-full px-2 py-1 text-center text-xs font-semibold {{ $statusColors[$o->status] ?? 'bg-gray-100 text-gray-700' }}"
                                        title="{{ $statuses[$o->status] ?? $o->status }}">
                                        {{ $statuses[$o->status] ?? $o->status }}
                                    </span>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-3 border-t border-gray-100 pt-2">
                                    <div class="min-w-0 truncate text-sm font-medium text-gray-900"
                                        title="{{ $o->recipient_name }}">
                                        {{ $o->recipient_name }}
                                    </div>
                                    <span
                                        class="w-28 shrink-0 truncate rounded-full px-2 py-1 text-center text-xs font-semibold {{ $payColors[$o->payment_status] ?? 'bg-gray-100 text-gray-700' }}"
                                        title="{{ $paymentStatuses[$o->payment_status] ?? $o->payment_status }}">
                                        {{ $paymentStatuses[$o->payment_status] ?? $o->payment_status }}
                                    </span>
                                </div>

                                <div
                                    class="mt-2 grid min-h-10 grid-cols-3 items-center gap-2 border-t border-gray-100 pt-2">
                                    <div class="w-full text-left text-xs text-gray-500">
                                        {{ $o->created_at->format('d/m/Y H:i') }}
                                    </div>
                                    <div class="w-full text-center text-base font-bold text-gray-900">
                                        {{ number_format($o->total, 0, ',', '.') }} ₫
                                    </div>
                                    <x-admin.action-button :href="route('admin.orders.show', $o)" label="Xem"
                                        icon="view" class="h-8 w-28 justify-center justify-self-end" />
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <x-admin.table-empty-row colspan="7" message="Chưa có đơn hàng nào." />
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>
    </div>

    @if ($orders->hasPages())
    <x-admin.pagination :paginator="$orders" />
    @endif
</div>
@endsection