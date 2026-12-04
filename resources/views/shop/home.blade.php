{{-- Trang chủ cửa hàng. --}}
@extends ('layouts.storefront')
@section ('title', 'Trang chủ')

@section ('content')
<section
    class="mb-4 flex flex-col gap-4 rounded-lg bg-gradient-to-r from-indigo-600 to-indigo-700 p-4 text-white sm:mb-6 sm:flex-row sm:items-center sm:justify-between sm:rounded-xl sm:p-8">
    <div>
        <h1 class="mb-1 text-xl font-bold sm:text-3xl md:text-4xl">Chào mừng đến Minh Thái Shop</h1>
        <p class="text-lg opacity-90 sm:text-base">Mua sắm công nghệ chính hãng, giao nhanh toàn quốc</p>
    </div>
    <x-shop.button href="{{ route('products.index') }}" variant="secondary" size="sm"
        class="shrink-0 self-start sm:self-center">
        <span>Xem sản phẩm</span>
        <x-icons.arrow direction="right" />
    </x-shop.button>
</section>

{{-- ===== BANNER TOP ===== --}}
@if ($bannersTop->count())
<section class="mb-4 sm:mb-6">
    <x-shop.banner-carousel :banners="$bannersTop" label="Banner đầu trang"
        grid-class="grid grid-cols-1 gap-2 sm:gap-4 md:grid-cols-2" banner-class="rounded-lg" />
</section>
@endif

<section class="mb-10">
    <x-shop.section-title title="Danh mục" class="mb-4" />
    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6 sm:gap-3">
        @foreach ($categories->take(6) as $c)
        <a href="{{ route('products.index', ['category' => $c->slug]) }}"
            class="bg-white rounded-xl overflow-hidden shadow-sm hover:shadow-md transition group">
            <div class="aspect-square bg-gray-100 overflow-hidden">
                @if ($c->image_url_full)
                <img src="{{ $c->image_url_full }}" alt="{{ $c->name }}" loading="lazy" decoding="async"
                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
                @else
                <div class="w-full h-full flex items-center justify-center text-gray-300 text-xs">
                    No image
                </div>
                @endif
            </div>
            <div class="p-1.5 text-center sm:p-2">
                <div class="line-clamp-2 text-[11px] font-medium leading-tight sm:text-xs">{{ $c->name }}</div>
            </div>
        </a>
        @endforeach
    </div>
</section>

@if ($featured->count())
<section class="mb-10">
    <x-shop.section-title title="Sản phẩm nổi bật" class="mb-4" />
    <div class="grid grid-cols-3 gap-2 md:grid-cols-4 md:gap-4 lg:grid-cols-4">
        @foreach ($featured as $product)
        <x-shop.product-card :product="$product" />
        @endforeach
    </div>
</section>
@endif

{{-- ===== BANNER MIDDLE ===== --}}
@if ($bannersMiddle->count())
<section class="mb-10">
    <x-shop.banner-carousel :banners="$bannersMiddle" label="Banner giữa trang" />
</section>
@endif

@if ($newest->count())
<section>
    <x-shop.section-title title="Sản phẩm mới" class="mb-4" />
    <div class="grid grid-cols-3 gap-2 md:grid-cols-4 md:gap-4 lg:grid-cols-4">
        @foreach ($newest as $product)
        <x-shop.product-card :product="$product" />
        @endforeach
    </div>
</section>
@endif

@if ($bannersBottom->count())
<section class="mt-10 mb-10">
    <x-shop.banner-carousel :banners="$bannersBottom" label="Banner cuối trang" />
</section>
@endif
@endsection