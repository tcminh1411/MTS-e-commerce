{{-- Mẫu giao diện danh sách sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Sản phẩm')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách sản phẩm
            <span class="text-gray-500">({{ $products->total() }})</span>
        </h2>
        <x-admin.create-button :href="route('admin.products.create')" label="Thêm sản phẩm" />
    </div>

    <form method="GET" action="{{ route('admin.products.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="product-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="product-search" name="q" value="{{ request('q') }}" placeholder="Tên hoặc SKU..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Danh mục</x-admin.label>
            <x-admin.select name="category_id" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected (request('category_id')==$c->id)
                    >
                    {{ $c->display_name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                @foreach (['draft' => 'Nháp', 'active' => 'Đang bán', 'inactive' => 'Ẩn'] as $k => $v)
                <option value="{{ $k }}" @selected (request('status')===$k)>
                    {{ $v }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'category_id', 'status']))
        <a href="{{ route('admin.products.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Ảnh</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên / SKU" :column="1" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Danh mục" :column="2" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Thương hiệu" :column="3" /></th>
                    <th class="px-4 py-3 text-right"><x-admin.sort-button label="Giá" :column="4" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($products as $p)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ảnh</span>
                        @if ($p->thumbnail)
                        <img src="{{ $p->thumbnail }}" class="h-12 w-12 object-cover rounded-lg sm:rounded-xl" />
                        @else
                        <div class="h-12 w-12 bg-gray-100 rounded-lg sm:rounded-xl"></div>
                        @endif
                    </td>
                    <td data-sort-value="{{ $p->name }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên / SKU</span>
                        <div class="font-medium">{{ $p->name }}</div>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $p->sku }}
                        </div>
                    </td>
                    <td data-sort-value="{{ $p->category?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục</span>
                        {{ $p->category?->name ?? '-' }}
                    </td>
                    <td data-sort-value="{{ $p->brand?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thương hiệu</span>
                        {{ $p->brand?->name ?? '-' }}
                    </td>
                    <td data-sort-value="{{ $p->is_on_sale ? $p->sale_price : $p->price }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá</span>
                        @if ($p->is_on_sale)
                        <div class="line-through text-gray-400 text-xs sm:text-sm">
                            {{ number_format($p->price) }}đ
                        </div>
                        <div class="text-red-600 font-semibold">
                            {{ number_format($p->sale_price) }}đ
                        </div>
                        @else
                        <div class="font-semibold">
                            {{ number_format($p->price) }}đ
                        </div>
                        @endif
                    </td>
                    <td data-sort-value="{{ $p->status }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @php
                        $map = ['draft'=>'bg-gray-200 text-gray-700','active'=>'bg-orange-100 text-orange-800','inactive'=>'bg-yellow-300 text-ink'];
                        @endphp
                        <x-admin.badge class="{{ $map[$p->status] }}">{{ $p->status }}</x-admin.badge>
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.edit-link :href="route('admin.products.edit', $p)" icon-only />
                        <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="inline"
                            data-confirm="Xoá sản phẩm này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                            @csrf
                            @method ('DELETE')
                            <x-admin.delete-button icon-only />
                        </form>
                    </div></td>
                </tr>
                @empty
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="7" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-400">
                        Không có sản phẩm.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($products->hasPages())
    <div><div class="max-w-full overflow-x-auto">{{ $products->links() }}</div></div>
    @endif
</div>
@endsection