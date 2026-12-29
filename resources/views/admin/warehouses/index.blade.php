@extends ('layouts.admin')
@section ('title', 'Kho hàng')
@section ('page_title', 'Kho hàng')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách kho hàng" :count="$warehouses->total()"
        :create-href="route('admin.warehouses.create')" create-label="Thêm kho" />

    <div class="min-w-0 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <x-admin.filter-panel :fields="['active_state']" placeholder="Tên hoặc mã kho..." input-id="warehouse-search">
            <x-admin.list-filter name="active_state" label="Trạng thái" :options="['active' => 'Hoạt động', 'inactive' => 'Ngừng hoạt động']" />
        </x-admin.filter-panel>
    </div>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Mã</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên kho" :column="1" /></th>
                    <th class="px-4 py-3 text-left">Điện thoại</th>
                    <th class="px-4 py-3 text-left">Địa chỉ</th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Số SP" :column="4" /></th>
                    <th class="px-4 py-3 text-center">Trạng thái</th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($warehouses as $w)
                <tr data-mobile-card="warehouses" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-card-field="code" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã</span>
                        {{ $w->code }}
                    </td>
                    <td data-card-field="title" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên kho</span>
                        {{ $w->name }}
                    </td>
                    <td data-card-field="phone" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Điện thoại</span>
                        {{ $w->phone ?: '-' }}
                    </td>
                    <td data-card-field="address" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 md:max-w-xs md:truncate" title="{{ $w->address }}"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Địa chỉ</span>
                        {{ $w->address ?: '-' }}
                    </td>
                    <td data-card-field="count" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số SP</span>
                        {{ $w->products_count }}
                    </td>
                    <td data-card-field="state" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <span
                            class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $w->is_active ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm">
                            {{ $w->is_active ? 'Hoạt động' : 'Tạm dừng' }}
                        </span>
                    </td>
                    <td data-card-field="actions" data-card-line="" class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.warehouses.edit', $w)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.warehouses.edit', $w)" icon-only /></span>
                        @if (!$w->has_stock && !$w->has_reservations && !$w->movements_exists && !$w->receipts_exists)
                        <form method="POST" action="{{ route('admin.warehouses.destroy', $w) }}"
                            class="inline-block ml-3" data-confirm="Xoá kho này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                            @csrf
                            @method ('DELETE')
                            <span class="mobile-action-text"><x-admin.delete-button /></span><span class="desktop-action-icon"><x-admin.delete-button icon-only /></span>
                        </form>
                        @endif
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Chưa có kho nào." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>
    @if ($warehouses->hasPages())
    <x-admin.pagination :paginator="$warehouses" />
    @endif
</div>
@endsection