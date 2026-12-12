{{-- Mẫu giao diện danh sách phiếu nhập kho trong trang quản trị. --}}
@extends('layouts.admin')
@section ('page_title', 'Phiếu nhập kho')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách phiếu nhập kho" :count="$receipts->total()"
        :create-href="route('admin.import_receipts.create')" create-label="Thêm phiếu nhập" />

    <form method="GET" action="{{ route('admin.import_receipts.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-4 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <div class="min-w-0">
            <x-admin.label for="receipt-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="receipt-search" name="q" value="{{ request('q') }}" placeholder="Mã phiếu / số hoá đơn"
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        <div class="min-w-0">
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                <option value="">Tất cả</option>
                @foreach (\App\Models\ImportReceipt::STATUSES as $k => $label)
                <option value="{{ $k }}" @selected(request('status')===$k)>{{ $label }}</option>
                @endforeach
            </x-admin.select>
        </div>
        <div class="min-w-0">
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Nhà cung cấp</x-admin.label>
            <x-admin.select name="supplier" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                <option value="">Tất cả</option>
                @foreach ($suppliers as $s)
                <option value="{{ $s->id }}" @selected((string) request('supplier')===(string) $s->id)>
                    {{ $s->name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Lọc
            </button>
            @if (request()->anyFilled(['q', 'status', 'supplier']))
                <a href="{{ route('admin.import_receipts.index') }}"
                    class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Xóa lọc
                </a>
            @endif
        </div>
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
                <tr data-mobile-card="import_receipts" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-card-field="title" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã</span>
                        <div class="font-medium">{{ $r->code }}</div>
                    </td>
                    <td data-card-field="supplier" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">NCC</span>
                        {{ $r->supplier?->name ?? '-' }}
                    </td>
                    <td data-card-field="warehouse" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kho</span>
                        {{ $r->warehouse?->name ?? '-' }}
                    </td>
                    <td data-card-field="price" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng</span>
                        <div class="font-semibold">{{ vnd($r->total) }}</div>
                    </td>
                    <td data-card-field="state" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @php
                        $map = ['completed' => 'bg-neutral-800 text-white', 'cancelled' => 'bg-red-600 text-white'];
                        @endphp
                        <span
                            class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $map[$r->status] ?? 'bg-gray-200 text-gray-700' }} text-xs sm:text-sm">{{ \App\Models\ImportReceipt::STATUSES[$r->status] }}</span>
                    </td>
                    <td data-card-field="date" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày tạo</span>
                        {{ $r->created_at?->format('d/m/Y H:i') }}
                    </td>
                    <td data-card-field="actions" data-card-line="" class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        @if ($r->isDraft())
                        <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.import_receipts.edit', $r)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.import_receipts.edit', $r)" icon-only /></span>
                        @endif
                        <span class="mobile-action-text"><x-admin.action-button :href="route('admin.import_receipts.show', $r)" label="Xem"
                            icon="view" /></span><span class="desktop-action-icon"><x-admin.action-button :href="route('admin.import_receipts.show', $r)" label="Xem"
                            icon="view" icon-only /></span>
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Không có phiếu nhập kho." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($receipts->hasPages())
    <x-admin.pagination :paginator="$receipts" />
    @endif
</div>
@endsection