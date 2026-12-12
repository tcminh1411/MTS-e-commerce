{{-- Mẫu giao diện danh sách sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Sản phẩm')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách sản phẩm" :count="$products->total()"
        :create-href="route('admin.products.create')" create-label="Thêm sản phẩm" />

    <form method="GET" action="{{ route('admin.products.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-4 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <div class="min-w-0">
            <x-admin.label for="product-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="product-search" name="q" value="{{ request('q') }}" placeholder="Tên hoặc SKU..."
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        <div class="min-w-0">
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Danh mục</x-admin.label>
            <x-admin.select name="category_id" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                <option value="">Tất cả</option>
                @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected (request('category_id')==$c->id)
                    >
                    {{ $c->display_name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div class="min-w-0">
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                <option value="">Tất cả</option>
                @foreach (['draft' => 'Nháp', 'active' => 'Đang bán', 'inactive' => 'Ẩn'] as $k => $v)
                <option value="{{ $k }}" @selected (request('status')===$k)>
                    {{ $v }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Lọc
            </button>
            @if (request()->anyFilled(['q', 'category_id', 'status']))
                <a href="{{ route('admin.products.index') }}"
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
                <tr data-mobile-card="products" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-card-field="photo" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ảnh</span>
                        @if ($p->thumbnail)
                        <img src="{{ $p->thumbnail }}" class="h-12 w-12 object-cover rounded-lg sm:rounded-xl" />
                        @else
                        <div class="h-12 w-12 bg-gray-100 rounded-lg sm:rounded-xl"></div>
                        @endif
                    </td>
                    <td data-card-field="title" data-sort-value="{{ $p->name }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên / SKU</span>
                        <div class="font-medium">{{ $p->name }}</div>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $p->sku }}
                        </div>
                    </td>
                    <td data-card-field="category" data-card-line="" data-sort-value="{{ $p->category?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục</span>
                        {{ $p->category?->name ?? '-' }}
                    </td>
                    <td data-card-field="brand" data-card-line="" data-sort-value="{{ $p->brand?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thương hiệu</span>
                        {{ $p->brand?->name ?? '-' }}
                    </td>
                    <td data-card-field="price" data-sort-value="{{ $p->is_on_sale ? $p->sale_price : $p->price }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá</span>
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
                    <td data-card-field="state" data-sort-value="{{ $p->status }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @php
                        $map = ['draft'=>'bg-gray-200 text-gray-700','active'=>'bg-orange-100 text-orange-800','inactive'=>'bg-yellow-300 text-ink'];
                        @endphp
                        <x-admin.badge class="{{ $map[$p->status] }}">{{ $p->status }}</x-admin.badge>
                    </td>
                    <td data-card-field="actions" data-card-line="" class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.products.edit', $p)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.products.edit', $p)" icon-only /></span>
                        <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="inline"
                            data-confirm="Xoá sản phẩm này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                            @csrf
                            @method ('DELETE')
                            <span class="mobile-action-text"><x-admin.delete-button /></span><span class="desktop-action-icon"><x-admin.delete-button icon-only /></span>
                        </form>
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Không có sản phẩm." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($products->hasPages())
    <x-admin.pagination :paginator="$products" />
    @endif
</div>
@endsection