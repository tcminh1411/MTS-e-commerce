{{-- Danh sách yêu cầu trả hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Trả hàng / Hoàn tiền')
@section ('title', 'Trả hàng / Hoàn tiền')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách trả hàng / hoàn tiền
            <span class="text-gray-500">({{ $returns->total() }})</span>
        </h2>
    </div>

    {{-- FILTER --}}
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow">
        <form method="GET" action="{{ route('admin.orders.returns.index') }}"
            class="grid grid-cols-1 gap-2 sm:gap-3 items-end md:grid-cols-12">
            <div class="md:col-span-3">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Trạng thái</x-admin.label>
                <x-admin.select name="status" class="w-full rounded-lg sm:rounded-xl border px-3 py-2 text-sm">
                    <option value="">Tất cả</option>
                    @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected (request('status')===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div class="md:col-span-6">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Tìm theo mã đơn</x-admin.label>
                <x-admin.input type="text" name="search" value="{{ request('search') }}" placeholder="VD: ORD-20261009-0001"
                    class="w-full rounded-lg sm:rounded-xl border px-3 py-2 text-sm" />
            </div>

            <div class="flex justify-end gap-2 md:col-span-3 flex-col sm:flex-row sm:justify-end">
                <button type="submit" class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Lọc
                </button>
                @if (request()->hasAny(['status', 'search']))
                <a href="{{ route('admin.orders.returns.index') }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">
                    Xoá lọc
                </a>
                @endif
            </div>
        </form>
    </div>

    {{-- TABLE --}}
    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 border-b text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3"><x-admin.sort-button label="Mã đơn" :column="1" /></th>
                    <th class="px-4 py-3">Khách hàng</th>
                    <th class="px-4 py-3 text-right"><x-admin.sort-button label="Tổng đơn" :column="3" /></th>
                    <th class="px-4 py-3"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                    <th class="px-4 py-3"><x-admin.sort-button label="Ngày yêu cầu" :column="5" /></th>
                    <th class="px-4 py-3">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($returns as $r)
                @php
                $st = [
                'pending' => 'bg-yellow-300 text-ink',
                'approved' => 'bg-orange-100 text-orange-800',
                'rejected' => 'bg-red-600 text-white',
                'refunded' => 'bg-neutral-800 text-white',
                ][$r->status] ?? 'bg-gray-100 text-gray-700';
                @endphp
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>{{ $r->id }}</td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã đơn</span>
                        {{ $r->order?->order_number ?? '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Khách hàng</span>
                        <div class="font-medium">
                            {{ $r->user?->full_name ?? 'Guest' }}
                        </div>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $r->user?->email ?? '-' }}
                        </div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng đơn</span>
                        {{ number_format($r->order?->total ?? 0, 0, ',', '.') }} ₫
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <x-admin.badge class="{{ $st }}">
                            {{ $statuses[$r->status] ?? $r->status }}
                        </x-admin.badge>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 md:whitespace-nowrap text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày yêu cầu</span>
                        {{ $r->requested_at?->format('d/m/Y H:i') }}
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.action-button :href="route('admin.orders.returns.show', $r)" label="Xem"
                            icon="view" icon-only />
                    </div></td>
                </tr>
                @empty
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="7" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500">
                        Chưa có yêu cầu trả hàng nào.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>

        @if ($returns->hasPages())
        <div class="p-3 border-t"><div class="max-w-full overflow-x-auto">{{ $returns->links() }}</div></div>
        @endif
    </div>
</div>
@endsection