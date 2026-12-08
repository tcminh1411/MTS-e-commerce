{{-- Mẫu giao diện danh sách tồn kho trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Tồn kho')
@section ('page_title', 'Tồn kho')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách tồn kho
            <span class="text-gray-500">({{ $inventories->total() }})</span>
        </h2>
        <x-admin.create-button :href="route('admin.inventories.create')" label="Thêm nhập / xuất kho" />
    </div>

    <form method="GET" action="{{ route('admin.inventories.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Kho hàng</x-admin.label>
            <x-admin.select name="warehouse_id" class="rounded-lg sm:rounded-xl border-gray-300 text-sm">
                <option value="">Tất cả kho</option>
                @foreach ($warehouses as $w)
                <option value="{{ $w->id }}" @selected ((string) $warehouseId===(string) $w->id)
                    >
                    {{ $w->code }} - {{ $w->name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="inventory-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="inventory-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="SKU hoặc tên sản phẩm..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if ($keyword !== '' || $warehouseId)
        <a href="{{ route('admin.inventories.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Kho" :column="0" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="SKU" :column="1" /></th>
                    <th class="px-4 py-3 text-left">Hình ảnh</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Sản phẩm" :column="3" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Tồn" :column="4" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($inventories as $inv)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-sort-value="{{ $inv->warehouse?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kho</span>
                        <span class="font-mono text-gray-700">{{ $inv->warehouse?->code ?? '-' }}</span>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $inv->warehouse?->name }}
                        </div>
                    </td>
                    <td data-sort-value="{{ $inv->variant?->sku ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span>
                        <span class="text-gray-800 font-medium">
                            {{ $inv->variant->name ?? 'Không xác định' }}
                            @if ($inv->variant->is_default)
                            <span class="text-gray-500 text-xs sm:text-sm">(Mặc định)</span>
                            @endif
                        </span>
                        <div class="text-gray-400 font-mono mt-1 text-xs sm:text-sm">{{ $inv->variant?->sku ?? '-' }}</div>
                    </td>
                    <td class="block min-w-0 px-0 py-0 md:table-cell md:px-4 md:py-3">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hình ảnh</span>
                        @if ($inv->variant?->product?->thumbnail)
                        <img
                        src="{{ $inv->variant?->product?->thumbnail }}"
                        alt="{{ $inv->variant?->product?->name ?? 'Sản phẩm' }}"
                        loading="lazy"
                        class="h-12 w-12 rounded-lg object-cover"
                        />
                        @else
                        <div class="h-12 w-12 rounded-lg bg-gray-100" role="img" aria-label="Chưa có hình ảnh"></div>
                        @endif
                    </td>
                    <td data-sort-value="{{ $inv->variant?->product?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                        {{ $inv->variant?->product?->name ?? '-' }}
                        @if ($inv->variant?->is_default)
                        <span class="ml-1 text-gray-500 text-xs sm:text-sm">(Mặc định)</span>
                        @endif
                    </td>
                    <td data-sort-value="{{ $inv->quantity }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center font-semibold"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn</span>
                        {{ $inv->quantity }}
                    </td>
                    <td data-sort-value="{{ $inv->quantity <= 0 ? '0-hết hàng' : ($inv->is_low_stock ? '1-sắp hết' : '2-còn hàng') }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @if ($inv->quantity <= 0) <x-admin.badge class="bg-red-100 text-red-700">Hết
                            hàng</x-admin.badge>
                            @elseif ($inv->is_low_stock)
                            <x-admin.badge class="bg-yellow-100 text-yellow-700">Sắp hết</x-admin.badge>
                            @else
                            <x-admin.badge class="bg-orange-100 text-orange-800">Còn hàng</x-admin.badge>
                            @endif
                    </td>
                </tr>
                @empty
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500">
                        Chưa có tồn kho nào.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>
    </div>
    @if ($inventories->hasPages())
    <div><div class="max-w-full overflow-x-auto">{{ $inventories->links() }}</div></div>
    @endif
</div>
@endsection