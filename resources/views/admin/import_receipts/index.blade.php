@extends('layouts.admin')
@section ('page_title', 'Phiếu nhập kho')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách phiếu nhập kho" :count="$receipts->total()"
        :create-href="auth()->user()->can('import-receipt.create') ? route('admin.import_receipts.create') : null" create-label="Thêm phiếu nhập" />

    <div class="min-w-0 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <x-admin.filter-panel :fields="['status', 'supplier', 'warehouse_id', 'date_from', 'date_to']" placeholder="Mã phiếu / số hoá đơn" input-id="receipt-search">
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
            <x-admin.list-filter name="warehouse_id" label="Kho nhập" :options="$warehouseOptions" />
            <x-admin.list-filter name="date_from" label="Ngày tạo từ" kind="date" />
            <x-admin.list-filter name="date_to" label="Đến ngày" kind="date" />
        </x-admin.filter-panel>
    </div>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Mã" :column="0" /></th>
                    <th class="px-4 py-3 text-left">NCC</th>
                    <th class="px-4 py-3 text-left">Kho</th>
                    <th class="px-4 py-3 text-right"><x-admin.sort-button label="Tổng" :column="3" /></th>
                    <th class="px-4 py-3 text-center">Trạng thái</th>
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
                        @if ($r->isDraft() && auth()->user()->can('import-receipt.update'))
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