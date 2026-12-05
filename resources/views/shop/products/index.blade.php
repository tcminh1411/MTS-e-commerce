{{-- Mẫu giao diện danh sách sản phẩm phía cửa hàng. --}}
@extends ('layouts.storefront')
@section ('title', 'Sản phẩm')

@section ('content')
<div class="space-y-6">
    <details class="relative mx-auto w-fit md:hidden">
        <summary
            class="cursor-pointer list-none rounded-lg border border-gray-300 bg-white px-5 py-2 text-center text-sm font-medium hover:bg-gray-50 select-none">
            ☰ Bộ lọc
        </summary>
        <form method="GET"
            class="flex flex-col items-stretch gap-3 rounded-xl bg-white p-3 shadow-sm sm:p-4 md:flex-row md:flex-wrap md:items-end mt-4">
            <div class="w-full md:min-w-[220px] md:flex-[2_1_260px]">
                <label class="block text-sm font-medium mb-1" for="product-search">
                    Từ khoá
                </label>
                <input id="product-search" name="q" value="{{ request('q') }}" placeholder="Tên sản phẩm..."
                    class="w-full border rounded px-3 py-2 text-sm" />
            </div>

            <div class="w-full md:min-w-[160px] md:flex-1">
                <label class="block text-sm font-medium mb-1" for="product-category">
                    Danh mục
                </label>
                <select id="product-category" name="category" class="w-full border rounded px-3 py-2 text-sm">
                    <option value="">Tất cả</option>
                    @foreach ($categories as $c)
                    <option value="{{ $c->slug }}" @selected(request('category')==$c->slug)>
                        {{ $c->display_name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:min-w-[150px] md:flex-1">
                <label class="block text-sm font-medium mb-1" for="product-brand">
                    Thương hiệu
                </label>
                <select id="product-brand" name="brand" class="w-full border rounded px-3 py-2 text-sm">
                    <option value="">Tất cả</option>
                    @foreach ($brands as $b)
                    <option value="{{ $b->slug }}" @selected(request('brand')===$b->slug)>
                        {{ $b->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:min-w-[210px] md:flex-[1.5_1_220px]">
                <label class="block text-sm font-medium mb-1">Giá (VND)</label>
                <div class="flex gap-2">
                    <input type="number" name="min_price" aria-label="Giá từ" placeholder="Từ"
                        value="{{ request('min_price') }}" class="w-full min-w-0 border rounded px-2 py-2 text-sm" />
                    <input type="number" name="max_price" aria-label="Giá đến" placeholder="Đến"
                        value="{{ request('max_price') }}" class="w-full min-w-0 border rounded px-2 py-2 text-sm" />
                </div>
            </div>

            <div class="w-full md:min-w-[150px] md:flex-1">
                <label class="block text-sm font-medium mb-1" for="product-sort">
                    Sắp xếp
                </label>
                <select id="product-sort" name="sort" class="w-full border rounded px-3 py-2 text-sm">
                    <option value="">Mới nhất</option>
                    <option value="price_asc" @selected(request('sort')==='price_asc' )>
                        Giá tăng dần
                    </option>
                    <option value="price_desc" @selected(request('sort')==='price_desc' )>
                        Giá giảm dần
                    </option>
                    <option value="popular" @selected(request('sort')==='popular' )>
                        Bán chạy
                    </option>
                </select>
            </div>

            <div class="flex w-full gap-2 md:w-auto items-center justify-center">
                <x-shop.button size="sm">
                    Áp dụng
                </x-shop.button>
                <x-shop.button href="{{ route('products.index') }}" variant="secondary" size="sm">
                    Reset
                </x-shop.button>
            </div>
        </form>
    </details>
</div>

<form method="GET" class="hidden items-end gap-3 rounded-xl bg-white p-4 shadow-sm md:flex">
    <div class="flex-1">
        <label class="mb-1 block text-sm font-medium">Từ khoá</label>
        <input name="q" value="{{ request('q') }}" placeholder="Tên sản phẩm..."
            class="w-full rounded border px-3 py-2 text-sm" />
    </div>
    <div class="flex-1">
        <label class="mb-1 block text-sm font-medium">Danh mục</label>
        <select name="category" class="w-full rounded border px-3 py-2 text-sm">
            <option value="">Tất cả</option>
            @foreach ($categories as $c)
            <option value="{{ $c->slug }}" @selected(request('category')==$c->slug)>{{ $c->display_name }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex-1">
        <label class="mb-1 block text-sm font-medium">Thương hiệu</label>
        <select name="brand" class="w-full rounded border px-3 py-2 text-sm">
            <option value="">Tất cả</option>
            @foreach ($brands as $b)
            <option value="{{ $b->slug }}" @selected(request('brand')===$b->slug)>{{ $b->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex-1">
        <label class="mb-1 block text-sm font-medium">Giá (VND)</label>
        <div class="flex gap-2">
            <input type="number" name="min_price" placeholder="Từ" value="{{ request('min_price') }}"
                class="w-full min-w-0 rounded border px-2 py-2 text-sm" />
            <input type="number" name="max_price" placeholder="Đến" value="{{ request('max_price') }}"
                class="w-full min-w-0 rounded border px-2 py-2 text-sm" />
        </div>
    </div>
    <div class="flex-1">
        <label class="mb-1 block text-sm font-medium">Sắp xếp</label>
        <select name="sort" class="w-full rounded border px-3 py-2 text-sm">
            <option value="">Mới nhất</option>
            <option value="price_asc" @selected(request('sort')==='price_asc' )>Giá tăng dần</option>
            <option value="price_desc" @selected(request('sort')==='price_desc' )>Giá giảm dần</option>
            <option value="popular" @selected(request('sort')==='popular' )>Bán chạy</option>
        </select>
    </div>
    <div class="flex gap-2">
        <x-shop.button size="sm">Áp dụng</x-shop.button>
        <x-shop.button href="{{ route('products.index') }}" variant="secondary" size="sm">Reset</x-shop.button>
    </div>
</form>

<div>
    <div class="mt-4 mb-4 flex items-center justify-between">
        <x-shop.section-title title="Sản phẩm" level="h1" class="mb-0" />
        <div class="text-sm text-gray-500">
            {{ $products->total() }} kết quả
        </div>
    </div>

    @if ($products->count())
    <div class="grid grid-cols-3 gap-2 md:grid-cols-4 md:gap-4 lg:grid-cols-4">
        @foreach ($products as $product)
        <x-shop.product-card :product="$product" />
        @endforeach
    </div>
    <div class="mt-6">{{ $products->links() }}</div>
    @else
    <x-shop.empty-state>Không tìm thấy sản phẩm phù hợp.</x-shop.empty-state>
    @endif
</div>
</div>
@endsection