{{-- Mẫu giao diện chi tiết sản phẩm phía cửa hàng. --}}
@extends ('layouts.storefront')
@section ('title', $product->name)

@section ('content')
<nav class="mb-4 flex flex-col items-start justify-between gap-3 text-sm text-gray-500 sm:flex-row sm:flex-wrap sm:items-center">
    <div class="line-clamp-2 min-w-0 break-words">
        <a href="{{ route('home') }}" class="hover:underline">Trang chủ</a>
        @if ($product->category)
        /
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}"
            class="hover:underline">{{ $product->category->name }}</a>
        @endif
        / <span class="text-gray-700">{{ $product->name }}</span>
    </div>

    <div class="flex w-full items-center gap-2 sm:w-auto">
        @auth
        @php
        $inWishlist = \App\Models\Wishlist::query()
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->where('product_id', $product->id)
            ->exists();
        @endphp
        <form method="POST" action="{{ route('wishlist.toggle', $product) }}">
            @csrf
            <x-shop.button type="submit" variant="secondary" size="icon"
                title="{{ $inWishlist ? 'Xoá khỏi yêu thích' : 'Thêm vào yêu thích' }}"
                class="{{ $inWishlist ? 'text-red-500 border-red-300 bg-red-50' : '' }}">
                <x-icon name="heart" :solid="$inWishlist" class="h-5 w-5" />
            </x-shop.button>
        </form>
        @else
        <x-shop.button href="{{ route('login') }}" variant="secondary" size="icon"
            title="Đăng nhập để yêu thích"><x-icon name="heart" class="h-5 w-5" /></x-shop.button>
        @endauth
        <div class="grid flex-1 gap-2 {{ $related->count() ? 'grid-cols-3 sm:w-[240px]' : 'grid-cols-2 sm:w-[160px]' }}">
        <a href="#reviewsSection"
            class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3 text-xs font-medium text-gray-700 hover:border-indigo-500 hover:text-indigo-700 sm:text-sm">
            Đánh giá
        </a>
        <a href="#productDescription"
            class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3 text-xs font-medium text-gray-700 hover:border-indigo-500 hover:text-indigo-700 sm:text-sm">
            Mô tả
        </a>
        @if ($related->count())
        <a href="#relatedProducts"
            class="inline-flex min-h-10 w-full items-center justify-center whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3 text-xs font-medium text-gray-700 hover:border-indigo-500 hover:text-indigo-700 sm:text-sm">
            Liên quan
        </a>
        @endif
        </div>
    </div>
</nav>

<div class="mx-auto mb-8 grid w-full max-w-5xl grid-cols-1 gap-4 md:mb-10 md:grid-cols-2 md:gap-8" x-data="{
            variants: @js($variantOptions),
            colorImages: @js($colorImages),
            selectedVariantId: @js($selectedVariantId),
            quantity: 1,
            mainImage: @js($initialImage ?: asset('images/product-placeholder.svg')),
            defaultImage: @js($product->images->firstWhere('is_primary', true)?->url ?? $product->images->first()?->url ?? asset('images/product-placeholder.svg')),
            productIsOnSale: @js($product->is_on_sale),
            productOriginalPriceLabel: @js(number_format($product->price).'đ'),
            productSalePriceLabel: @js(number_format($product->sale_price ?? $product->price).'đ'),

chosen: {},
groups: [],
useGroups: false,

init() {
    const groups = new Map();

    for (const variant of this.variants) {
        for (const option of variant.options) {
            if (!groups.has(option.groupId)) {
                groups.set(option.groupId, {
                    id: option.groupId,
                    name: option.groupName,
                    type: option.groupType,
                    values: new Map(),
                });
            }

            groups.get(option.groupId).values.set(option.valueId, {
                id: option.valueId,
                label: option.label,
                swatch: option.swatch,
            });
        }
    }

    this.groups = Array.from(groups.values(), group => ({
        id: group.id,
        name: group.name,
        type: group.type,
        values: Array.from(group.values.values()),
    }));

    // Dữ liệu cũ thiếu thuộc tính hoặc có hai SKU cùng tổ hợp:
    // cho khách chọn trực tiếp theo tên biến thể.
    const combinations = this.variants.map(variant =>
        variant.options
            .map(option => `${option.groupId}:${option.valueId}`)
            .sort()
            .join('|')
    );

    this.useGroups = this.groups.length > 0
        && this.variants.every(variant =>
            variant.options.length === this.groups.length
            && new Set(variant.options.map(option => option.groupId)).size === this.groups.length
        )
        && new Set(combinations).size === this.variants.length;

    if (this.selectedVariant) {
        this.chosen = Object.fromEntries(
            this.selectedVariant.options.map(option => [option.groupId, option.valueId])
        );
    }
},

variantStyle(variant) {
    return variant.options.find(option => option.swatch)?.swatch || {};
},
get selectedVariant() {
    return this.variants.find(variant => variant.id === this.selectedVariantId) ?? null;
},

get canAddToCart() {
    return @js(! $hasVariants) || this.selectedVariant !== null;
},

get canBuyNow() {
    return @js(! $hasVariants)
        || (this.selectedVariant !== null && this.selectedVariant.stock >= this.quantity);
},

matches(variant, choices) {
    return Object.entries(choices).every(([groupId, valueId]) =>
        variant.options.some(option =>
            option.groupId === Number(groupId) && option.valueId === valueId
        )
    );
},

canPick(groupId, valueId) {
    const choices = { ...this.chosen, [groupId]: valueId };
    return this.variants.some(variant =>
        this.matches(variant, choices)
    );
},

pick(groupId, valueId) {
    const choices = { ...this.chosen };

    if (choices[groupId] === valueId) {
        delete choices[groupId];
    } else {
        if (!this.canPick(groupId, valueId)) return;
        choices[groupId] = valueId;
    }

    this.chosen = choices;

    const complete = Object.keys(choices).length === this.groups.length;
    const variant = complete
        ? this.variants.find(item => this.matches(item, choices))
        : null;

    if (variant) {
        this.selectVariant(variant.id);
        return;
    }

    this.selectedVariantId = null;
    const colorGroup = this.groups.find(group => group.type === 'color');
    const selectedColorValueId = colorGroup ? choices[colorGroup.id] : null;
    const matchingVariant = selectedColorValueId
        ? this.variants.find(item => this.matches(item, choices))
        : null;
    this.mainImage = (selectedColorValueId ? this.colorImages[selectedColorValueId] : null)
        || matchingVariant?.image
        || this.defaultImage;
},

selectVariant(id) {
    const variant = this.variants.find(item => item.id === id);
    this.selectedVariantId = variant?.id ?? null;
    this.mainImage = variant?.image || this.defaultImage;

    if (variant) {
        this.quantity = Math.max(1, Math.min(Number(this.quantity) || 1, 99));
    }
},

            selectImage(event) {
                this.mainImage = event.currentTarget.dataset.image;
            },
        }">
    <div class="min-w-0">
        <div class="group aspect-square overflow-hidden rounded-xl bg-gray-100 mb-3">
            <img id="mainImg" src="{{ $initialImage ?: asset('images/product-placeholder.svg') }}"
                x-bind:src="mainImage"
                onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}';"
                alt="{{ $product->name }}" loading="lazy" decoding="async"
                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" />
        </div>

        @if ($product->images->count() > 1)
        <div class="grid grid-cols-5 gap-2">
            @foreach ($product->images as $img)
            <x-shop.button type="button" variant="secondary" size="none"
                data-image="{{ $img->url }}" x-on:click="selectImage($event)"
                class="group aspect-square w-full overflow-hidden border p-0 hover:border-indigo-500">
                <img src="{{ $img->url }}" loading="lazy" decoding="async"
                    onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}';"
                    alt="{{ $product->name }}"
                    class="h-full w-full object-cover transition-transform duration-300 ease-out group-hover:scale-110" />
            </x-shop.button>
            @endforeach
        </div>
        @endif
    </div>

    <div>
        <div class="text-sm text-gray-500 mb-1">
            {{ $product->brand?->name }}
        </div>
        <x-shop.section-title :title="$product->name" level="h1" class="mb-3" />

        <div class="mb-4 flex items-center justify-between gap-3 text-sm text-gray-500">
            <span>Đã bán {{ number_format($product->sold_count) }}</span>
            @if ($product->rating_count > 0)
            <span class="inline-flex items-center gap-1 whitespace-nowrap">
                <x-icon name="star" solid class="h-4 w-4 text-yellow-500" />
                {{ number_format($product->rating_avg, 1) }}
                <span class="hidden sm:inline">({{ $product->rating_count }})</span>
            </span>
            @endif
        </div>

        <div class="mb-5 flex items-end justify-between gap-3 rounded-xl bg-gray-50 p-3 sm:p-4">
            <x-shop.price tone="muted" class="block text-sm font-normal line-through"
                x-show="selectedVariant ? selectedVariant.isOnSale : productIsOnSale"
                x-text="selectedVariant ? selectedVariant.originalPriceLabel : productOriginalPriceLabel">
                {{ number_format($selectedVariant['price'] ?? $product->price) }}đ
            </x-shop.price>
            <x-shop.price :tone="$product->is_on_sale ? 'sale' : 'default'" class="ml-auto block text-2xl font-bold sm:text-3xl"
                x-text="selectedVariant ? (selectedVariant.salePriceLabel ?? selectedVariant.priceLabel) : productSalePriceLabel">
                {{ number_format($selectedVariant['salePrice'] ?? $selectedVariant['price'] ?? $product->sale_price ?? $product->price) }}đ
            </x-shop.price>
        </div>

        <p class="text-sm text-gray-700 mb-5">{{ $product->short_description }}</p>

        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end">
            <form method="POST" action="{{ route('cart.store') }}" class="grid w-full min-w-0 grid-cols-2 gap-2 sm:grid-cols-[80px_minmax(0,1fr)_minmax(0,1fr)] sm:flex-1">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}" />
                @if ($variantOptions->isNotEmpty())
                <input type="hidden" name="variant_id" x-bind:value="selectedVariantId" />
                @endif

                @if ($variantOptions->isNotEmpty())
                <div class="col-span-2 mb-2 w-full min-w-0 space-y-4 sm:col-span-3">
                    <template x-if="useGroups">
                        <div class="space-y-4">
                            <template x-for="group in groups" :key="group.id">
                                <fieldset>
                                    <legend class="mb-2 text-sm font-semibold text-gray-800"
                                        x-text="group.name"></legend>

                                    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,5rem),1fr))] gap-2">
                                        <template x-for="value in group.values" :key="value.id">
                                            <x-shop.button type="button" variant="secondary" size="sm"
                                                x-on:click="pick(group.id, value.id)"
                                                x-bind:disabled="!canPick(group.id, value.id)"
                                                x-bind:style="value.swatch || {}"
                                                x-bind:aria-pressed="chosen[group.id] === value.id"
                                                x-bind:class="chosen[group.id] === value.id
                                                ? 'border-indigo-600 bg-indigo-50 text-indigo-700'
                                                : 'border-gray-300 bg-white text-gray-700'"
                                                class="min-w-0 aria-pressed:ring-2 aria-pressed:ring-indigo-600 aria-pressed:ring-offset-2 min-h-11 border !px-1 py-2 [overflow-wrap:anywhere] enabled:hover:border-indigo-500 disabled:opacity-40"
                                                x-text="value.label"></x-shop.button>
                                        </template>
                                    </div>
                                </fieldset>
                            </template>
                        </div>
                    </template>

                    <template x-if="!useGroups">
                        <fieldset>
                            <legend class="mb-2 text-sm font-semibold">Phân loại</legend>
                            <div class="grid gap-2"
                                x-bind:style="{ gridTemplateColumns: `repeat(${Math.min(variants.length, 2)}, minmax(0, 1fr))` }">
                                <template x-for="variant in variants" :key="variant.id">
                                    <x-shop.button type="button" variant="secondary" size="sm"
                                        x-on:click="selectVariant(variant.id)"
                                        x-bind:style="variantStyle(variant)"
                                        x-bind:aria-pressed="selectedVariantId === variant.id"
                                        x-bind:class="selectedVariantId === variant.id
                                        ? 'border-indigo-600 bg-indigo-50 text-indigo-700'
                                        : 'border-gray-300 text-gray-700'"
                                        class="min-w-0 aria-pressed:ring-2 aria-pressed:ring-indigo-600 aria-pressed:ring-offset-2 min-h-11 border !px-1 py-2 [overflow-wrap:anywhere] disabled:opacity-40"
                                        x-text="variant.name"></x-shop.button>
                                </template>
                            </div>
                        </fieldset>
                    </template>
                </div>
                @endif

                <input type="number" name="quantity" value="1" min="1" max="99" x-model.number="quantity"
                    x-bind:max="99"
                    x-bind:disabled="!canAddToCart" class="col-span-2 h-10 w-full rounded-lg border px-3 text-center text-sm sm:col-span-1" />
                <x-shop.button type="submit" size="sm" x-bind:disabled="!canAddToCart"
                    class="min-h-11 w-full min-w-0 whitespace-nowrap !px-1 sm:col-span-1">
                    Thêm vào giỏ
                </x-shop.button>
                <x-shop.button type="submit" formaction="{{ route('checkout.buy-now') }}"
                    x-bind:disabled="!canBuyNow" size="sm" class="min-h-11 w-full min-w-0 whitespace-nowrap !px-1 sm:col-span-1 disabled:bg-gray-300 disabled:text-gray-600">
                    Mua ngay
                </x-shop.button>
            </form>
        </div>

        <div class="text-sm text-gray-500 space-y-1">
            <div x-show="selectedVariant ? selectedVariant.weightGram !== null : @js($product->weight_gram !== null)">
                Cân nặng:
                <span
                    x-text="selectedVariant ? selectedVariant.weightGram : @js($product->weight_gram)">{{ $selectedVariant['weightGram'] ?? $product->weight_gram }}</span>g
            </div>
            <div x-show="selectedVariant ? Boolean(selectedVariant.sku) : @js((bool) $product->sku)">
                Mã SP: <span
                    x-text="selectedVariant ? selectedVariant.sku : @js($product->sku)">{{ $selectedVariant['sku'] ?? $product->sku }}</span>
            </div>
            @if ($hasVariants)
            <div aria-live="polite" x-text="selectedVariant
            ? (selectedVariant.stock > 0 ? 'Còn hàng: ' + selectedVariant.stock : 'Hết hàng')
            : variants.some(variant => variant.stock > 0)
                ? 'Vui lòng chọn phân loại sản phẩm'
                : 'Hết hàng'"></div>
            @endif
        </div>
        <div class="mt-5 p-4 bg-indigo-50 border border-indigo-200 rounded-xl">
            <p class="mb-2 flex items-center gap-1.5 text-sm font-medium text-indigo-800"><x-icon name="bell" class="h-4 w-4" /> Nhận thông báo khi có hàng trở lại</p>
            <form method="POST" action="{{ route('stock-alerts.store', $product) }}" class="flex flex-col gap-2 sm:flex-row">
                @csrf
                <input type="email" name="email" value="{{ \Illuminate\Support\Facades\Auth::user()?->email }}"
                    placeholder="email@example.com" required class="h-10 min-w-0 flex-1 rounded-lg border px-3 text-sm" />
                <x-shop.button type="submit" class="w-full whitespace-nowrap sm:w-auto">
                    Đăng ký
                </x-shop.button>
            </form>
            @error ('email')
            <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>

{{-- ===== REVIEWS ===== --}}
<div id="reviewsSection" class="mb-10 scroll-mt-24 rounded-xl bg-white p-4 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <x-shop.section-title title="Đánh giá sản phẩm" class="mb-0" />
        @if ($product->rating_count > 0)
        <div class="text-sm text-gray-600">
            <x-icon name="star" solid class="inline h-5 w-5 align-text-bottom text-yellow-500" />
            <span class="font-semibold text-gray-900">{{ number_format($product->rating_avg, 1) }}</span>
            / 5 · {{ $product->rating_count }} đánh giá
        </div>
        @endif
    </div>

    @if ($product->reviews->isEmpty())
    <p class="text-sm text-gray-500">Chưa có đánh giá nào cho sản phẩm này.</p>
    @else
    <div class="space-y-4">
        @foreach ($product->reviews as $rv)
        <div class="border-b last:border-0 pb-4 last:pb-0">
            <div class="flex flex-wrap items-center gap-3 mb-1">
                <span class="font-medium text-gray-900">{{ $rv->user?->full_name ?? 'Ẩn danh' }}</span>
                <x-rating-stars :rating="$rv->rating" />
                <span class="text-xs text-gray-400">{{ $rv->created_at->format('d/m/Y') }}</span>
            </div>
            @if ($rv->comment)
            <p class="text-sm text-gray-700">{{ $rv->comment }}</p>
            @endif
        </div>
        @endforeach
    </div>
    @endif
</div>

<div id="productDescription" class="mb-10 scroll-mt-24 rounded-xl bg-white p-4 shadow-sm sm:p-6">
    <x-shop.section-title title="Mô tả sản phẩm" class="mb-3" />
    <div class="prose max-w-none text-sm text-gray-700">
        {!! $product->description !!}
    </div>
</div>

@if ($related->count())
<section id="relatedProducts" class="scroll-mt-24">
    <x-shop.section-title title="Sản phẩm liên quan" class="mb-4" />
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4 md:gap-4">
        @foreach ($related as $product)
        <x-shop.product-card :product="$product" />
        @endforeach
    </div>
</section>
@endif
@endsection