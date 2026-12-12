{{-- Danh sách yêu cầu trả hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Trả hàng / Hoàn tiền')
@section ('title', 'Trả hàng / Hoàn tiền')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách trả hàng / hoàn tiền" :count="$returns->total()" />

    {{-- FILTER --}}
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow">
        <form method="GET" action="{{ route('admin.orders.returns.index') }}"
            class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-12">
            <div class="min-w-0 lg:col-span-5">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Tìm theo mã đơn
                </x-admin.label>
                <x-admin.input type="text" name="search" value="{{ request('search') }}"
                    placeholder="VD: ORD-20261009-0001"
                    class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
            </div>

            <div class="min-w-0 lg:col-span-3">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Trạng thái
                </x-admin.label>
                <x-admin.select name="status" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                    <option value="">Tất cả</option>
                    @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected (request('status')===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>
            <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2 col-span-2 lg:col-span-4">
                <button type="submit"
                    class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                    Lọc
                </button>
                @if (request()->anyFilled(['search', 'status']))
                    <a href="{{ route('admin.orders.returns.index') }}"
                        class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                        Xóa lọc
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
                    <th class="px-4 py-3">
                        <x-admin.sort-button label="Mã đơn" :column="1" />
                    </th>
                    <th class="px-4 py-3">Khách hàng</th>
                    <th class="px-4 py-3 text-right">
                        <x-admin.sort-button label="Tổng đơn" :column="3" />
                    </th>
                    <th class="px-4 py-3">
                        <x-admin.sort-button label="Trạng thái" :column="4" />
                    </th>
                    <th class="px-4 py-3">
                        <x-admin.sort-button label="Ngày yêu cầu" :column="5" />
                    </th>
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
                <tr data-mobile-card="returns"
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                    <td data-card-field="id" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                            class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>{{ $r->id }}</td>
                    <td data-card-field="title" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã đơn</span>
                        {{ $r->order?->order_number ?? '-' }}
                    </td>
                    <td data-card-field="customer" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                            class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Khách hàng</span>
                        <div class="font-medium">
                            {{ $r->user?->full_name ?? 'Guest' }}
                        </div>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $r->user?->email ?? '-' }}
                        </div>
                    </td>
                    <td data-card-field="price"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng đơn</span>
                        {{ number_format($r->order?->total ?? 0, 0, ',', '.') }} ₫
                    </td>
                    <td data-card-field="state" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                            class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <x-admin.badge class="{{ $st }}">
                            {{ $statuses[$r->status] ?? $r->status }}
                        </x-admin.badge>
                    </td>
                    <td data-card-field="date"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 md:whitespace-nowrap text-xs sm:text-sm">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày yêu cầu</span>
                        {{ $r->requested_at?->format('d/m/Y H:i') }}
                    </td>
                    <td data-card-field="actions" data-card-line=""
                        class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                        <div class="flex justify-end gap-1">
                            <x-admin.action-button :href="route('admin.orders.returns.show', $r)" label="Xem"
                                icon="view" />
                        </div>
                    </td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Chưa có yêu cầu trả hàng nào." />
                @endforelse
            </tbody>
        </x-admin.table>

        @if ($returns->hasPages())
        <x-admin.pagination :paginator="$returns" bordered />
        @endif
    </div>
</div>
@endsection