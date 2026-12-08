{{-- Mẫu giao diện danh sách phiếu nhập kho trong trang quản trị. --}}
@extends('layouts.admin')
@section ('page_title', 'Phiếu nhập kho')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách phiếu nhập kho
            <span class="text-gray-500">({{ $receipts->total() }})</span>
        </h2>
        <x-admin.create-button :href="route('admin.import_receipts.create')" label="Thêm phiếu nhập" />
    </div>

    <form method="GET" action="{{ route('admin.import_receipts.index') }}"
        class="flex flex-col items-stretch gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow md:flex-row md:items-end md:flex-wrap">
        <div class="w-full flex-1 md:min-w-[220px]">
            <x-admin.label for="receipt-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="receipt-search" name="q" value="{{ request('q') }}" placeholder="Mã phiếu / số hoá đơn"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                @foreach (\App\Models\ImportReceipt::STATUSES as $k => $label)
                <option value="{{ $k }}" @selected(request('status')===$k)>{{ $label }}</option>
                @endforeach
            </x-admin.select>
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Nhà cung cấp</x-admin.label>
            <x-admin.select name="supplier" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                @foreach ($suppliers as $s)
                <option value="{{ $s->id }}" @selected((string) request('supplier')===(string) $s->id)>
                    {{ $s->name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'status', 'supplier']))
        <a href="{{ route('admin.import_receipts.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Mã" :column="0" /></th>
                    <th class="px-4 py-3 text-left">NCC</th>
                    <th class="px-4 py-3 text-left">Kho</th>
                    <th class="px-4 py-3 text-right"><x-admin.sort-button label="Tổng" :column="3" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Ngày tạo" :column="5" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($receipts as $r)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã</span>
                        <div class="font-medium">{{ $r->code }}</div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">NCC</span>
                        {{ $r->supplier?->name ?? '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kho</span>
                        {{ $r->warehouse?->name ?? '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng</span>
                        <div class="font-semibold">{{ vnd($r->total) }}</div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @php
                        $map = ['completed' => 'bg-neutral-800 text-white', 'cancelled' => 'bg-red-600 text-white'];
                        @endphp
                        <span
                            class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $map[$r->status] ?? 'bg-gray-200 text-gray-700' }} text-xs sm:text-sm">{{ \App\Models\ImportReceipt::STATUSES[$r->status] }}</span>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày tạo</span>
                        {{ $r->created_at?->format('d/m/Y H:i') }}
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        @if ($r->isDraft())
                        <x-admin.edit-link :href="route('admin.import_receipts.edit', $r)" icon-only />
                        @endif
                        <x-admin.action-button :href="route('admin.import_receipts.show', $r)" label="Xem"
                            icon="view" icon-only />
                    </div></td>
                </tr>
                @empty
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="7" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-400">
                        Không có phiếu nhập kho.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($receipts->hasPages())
    <div><div class="max-w-full overflow-x-auto">{{ $receipts->links() }}</div></div>
    @endif
</div>
@endsection