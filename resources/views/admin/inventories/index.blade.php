{{-- Mẫu giao diện danh sách tồn kho trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Tồn kho')
@section ('page_title', 'Tồn kho')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách tồn kho" :count="$inventories->total()"
        :create-href="route('admin.inventories.create')" create-label="Thêm nhập / xuất kho" />

    <form method="GET" action="{{ route('admin.inventories.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-12 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <div class="min-w-0 lg:col-span-3">
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Kho hàng</x-admin.label>
            <x-admin.select name="warehouse_id" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                <option value="">Tất cả kho</option>
                @foreach ($warehouses as $w)
                <option value="{{ $w->id }}" @selected ((string) $warehouseId===(string) $w->id)
                    >
                    {{ $w->code }} - {{ $w->name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div class="min-w-0 lg:col-span-5">
            <x-admin.label for="inventory-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="inventory-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="SKU hoặc tên sản phẩm..."
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2 col-span-2 lg:col-span-4">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Lọc
            </button>
            @if (request()->anyFilled(['warehouse_id', 'q']))
                <a href="{{ route('admin.inventories.index') }}"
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
                <tr data-mobile-card="inventories" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-card-field="warehouse" data-sort-value="{{ $inv->warehouse?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kho</span>
                        <span class="font-mono text-gray-700">{{ $inv->warehouse?->code ?? '-' }}</span>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $inv->warehouse?->name }}
                        </div>
                    </td>
                    <td data-card-field="sku" data-card-line="" data-sort-value="{{ $inv->variant?->sku ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span>
                        <span class="text-gray-800 font-medium">
                            {{ $inv->variant->name ?? 'Không xác định' }}
                            @if ($inv->variant->is_default)
                            <span class="text-gray-500 text-xs sm:text-sm">(Mặc định)</span>
                            @endif
                        </span>
                        <div class="text-gray-400 font-mono mt-1 text-xs sm:text-sm">{{ $inv->variant?->sku ?? '-' }}</div>
                    </td>
                    <td data-card-field="photo" class="block min-w-0 px-0 py-0 md:table-cell md:px-4 md:py-3">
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
                    <td data-card-field="title" data-sort-value="{{ $inv->variant?->product?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                        {{ $inv->variant?->product?->name ?? '-' }}
                        @if ($inv->variant?->is_default)
                        <span class="ml-1 text-gray-500 text-xs sm:text-sm">(Mặc định)</span>
                        @endif
                    </td>
                    <td data-card-field="stock" data-sort-value="{{ $inv->quantity }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center font-semibold"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn</span>
                        {{ $inv->quantity }}
                    </td>
                    <td data-card-field="state" data-card-line="" data-sort-value="{{ $inv->quantity <= 0 ? '0-hết hàng' : ($inv->is_low_stock ? '1-sắp hết' : '2-còn hàng') }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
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
                <x-admin.table-empty-row colspan="6" message="Chưa có tồn kho nào." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>
    @if ($inventories->hasPages())
    <x-admin.pagination :paginator="$inventories" />
    @endif
</div>
@endsection