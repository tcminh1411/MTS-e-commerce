{{-- Thẻ sản phẩm dùng trong cửa hàng. --}}
@php
$buyNowVariants = $product->variants->map(fn ($variant) => [
'id' => (int) $variant->id,
'name' => $variant->display_name,
'image' => $product->variantImageUrl($variant),
'price' => number_format($variant->final_price).'đ',
'stock' => (int) $variant->available_stock,
'options' => $variant->attributeValues->map(fn ($value) => [
'groupId' => (int) $value->attribute_id,
'groupName' => $value->attribute->name,
'valueId' => (int) $value->id,
'label' => $value->value,
'groupType' => $value->attribute->type,
'swatch' => $value->swatch(),
])->values()->all(),
])->values();
$variantCount = (int) ($product->variants_count ?? $buyNowVariants->count());
$activeVariantCount = (int) ($product->active_variants_count ?? $buyNowVariants->count());
$hasUnavailableVariants = ($variantCount > 0 && $activeVariantCount === 0)
|| ($product->product_type === 'variable' && $variantCount === 0);
$ratingAverage = min(5, max(0, (float) $product->rating_avg));
$ratingCount = (int) $product->rating_count;
$displayRating = round($ratingAverage * 2) / 2;
$modalName = $buyNowVariants->count() > 1 && !$hasUnavailableVariants
? 'buy-now-modal-'.(string) \Illuminate\Support\Str::uuid()
: null;
$cover = ($buyNowVariants->count() === 1 ? $buyNowVariants->first()['image'] : null)
    ?: ($product->thumbnail ?? asset('images/product-placeholder.svg'));
$srcset = \App\Support\CatalogImage::srcset($cover);
@endphp

<article x-data="mtsCard({
        variants: @js($buyNowVariants),
        selectedVariantId: null,
        cover: @js($cover),
        cartAction: @js(route('cart.store')),
        buyNowAction: @js(route('checkout.buy-now')),
    })"
    class="group relative flex min-w-0 flex-col overflow-hidden rounded-xl border border-gray-300 bg-white p-1.5 shadow-sm transition hover:border-indigo-400 hover:shadow-md sm:p-2">
    <a href="{{ route('products.show', $product->slug) }}" class="flex min-w-0 flex-1 flex-col">
        <div
            class="relative flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-white p-3 sm:p-4">
            @if ($product->is_on_sale && $product->price > 0)
            <span
                class="absolute left-1.5 top-1.5 z-10 rounded-md bg-yellow-400 px-1.5 py-0.5 text-[10px] font-bold text-ink sm:text-xs">
                -{{ round((1 - $product->sale_price / $product->price) * 100) }}%
            </span>
            @endif
            <img src="{{ $cover }}" x-bind:src="previewImage"
                @if ($srcset)
                srcset="{{ $srcset }}" sizes="(min-width: 1280px) 252px, (min-width: 768px) 23vw, 46vw"
                x-init="$el.dataset.coverSet = $el.srcset" x-effect="if (previewImage === cover) { $el.srcset = $el.dataset.coverSet } else { $el.removeAttribute('srcset') }"
                @endif
                onerror="this.onerror=null;this.removeAttribute('srcset');this.src='{{ asset('images/product-placeholder.svg') }}';"
                alt="" loading="lazy" decoding="async"
                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105" />
        </div>
        <div class="flex flex-1 flex-col p-2 sm:p-3">
            <div class="mb-1 truncate text-[11px] text-gray-500 sm:text-xs">
                {{ $product->brand?->name }}
            </div>
            <h2
                class="line-clamp-1 min-w-0 flex-1 break-words text-xs font-medium leading-tight sm:line-clamp-2 sm:text-sm">
                {{ $product->name }}
            </h2>
            <div class="mt-1 flex min-w-0 items-center justify-between gap-1 text-[11px] sm:gap-1.5 sm:text-xs">
                <span class="min-w-0 truncate text-gray-500">
                    Đã bán {{ number_format((int) $product->sold_count, 0, ',', '.') }}
                </span>
                @if ($ratingCount > 0)
                <span role="img" aria-label="Đánh giá {{ number_format($ratingAverage, 1) }} trên 5 sao"
                    class="inline-flex shrink-0 items-center gap-0.5 whitespace-nowrap">
                    <span class="hidden items-center gap-0.5 sm:flex">
                        @for ($star = 1; $star <= 5; $star++) <span class="relative inline-flex text-gray-300"
                            aria-hidden="true">
                            <x-icon name="star" solid class="h-3.5 w-3.5" />
                            @if ($displayRating >= $star - 0.5)
                            <span
                                class="absolute inset-y-0 left-0 overflow-hidden text-yellow-400 {{ $displayRating >= $star ? 'w-full' : 'w-1/2' }}">
                                <x-icon name="star" solid class="h-3.5 w-3.5" />
                            </span>
                            @endif
                    </span>
                    @endfor
                </span>
                <x-icon name="star" solid class="h-3 w-3 text-yellow-400 sm:hidden" />
                <span class="font-medium text-gray-700">{{ number_format($ratingAverage, 1) }}</span>
                <span class="hidden text-gray-500 sm:inline">({{ $ratingCount }})</span>
                </span>
                @else
                <span class="hidden shrink-0 text-gray-600 sm:inline">Chưa có đánh giá</span>
                @endif
            </div>
            @if ($product->is_on_sale)
            <div class="mt-2 flex min-w-0 items-baseline justify-between gap-2">
                <x-shop.price tone="sale" class="min-w-0 text-left text-xs font-semibold sm:text-sm">
                    {{ number_format($product->sale_price) }}đ
                </x-shop.price>
                <x-shop.price tone="muted" class="hidden text-[10px] font-normal line-through sm:block sm:text-xs">
                    {{ number_format($product->price) }}đ
                </x-shop.price>
            </div>
            @else
            <div class="mt-2 flex min-w-0 justify-end">
                <x-shop.price tone="default" class="text-xs font-semibold sm:text-sm">
                    {{ number_format($product->price) }}đ
                </x-shop.price>
            </div>
            @endif
        </div>
    </a>

    <div class="p-2 pt-0 sm:p-3 sm:pt-0">
        @if ($hasUnavailableVariants)
        <x-shop.button type="button" disabled size="sm" class="w-full disabled:bg-gray-300 disabled:text-gray-600">
            Hết phân loại khả dụng
        </x-shop.button>
        @elseif ($buyNowVariants->count() > 1)
        <div class="flex items-stretch gap-1 sm:gap-2">
            <x-shop.button type="button" variant="secondary" size="icon"
                x-on:click="purchaseIntent = 'cart'; selectedVariantId = null; chosen = {}; prepareOptions(); $dispatch('open-modal', '{{ $modalName }}')"
                aria-label="Thêm nhanh vào giỏ" title="Thêm nhanh vào giỏ"
                class="!w-9 shrink-0 border-indigo-600 text-indigo-600 hover:bg-indigo-50 sm:w-10">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    class="h-5 w-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                </svg>
            </x-shop.button>
            <x-shop.button type="button"
                x-on:click="purchaseIntent = 'buy-now'; selectedVariantId = null; chosen = {}; prepareOptions(); $dispatch('open-modal', '{{ $modalName }}')"
                size="sm" class="min-w-0 flex-1 !px-0.5 !text-[11px] sm:!text-sm">
                Mua ngay
            </x-shop.button>
        </div>

        <x-modal name="{{ $modalName }}" maxWidth="lg" focusable>
            <div role="dialog" aria-modal="true" aria-labelledby="quick-view-title-{{ $modalName }}" class="p-3 sm:p-5">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <img x-bind:src="optionsReady ? previewImage : null" loading="lazy" alt="" class="h-16 w-16 shrink-0 rounded-lg border object-contain" />
                    <div>
                        <h2 id="quick-view-title-{{ $modalName }}" class="text-sm font-bold">
                            Chọn phân loại
                        </h2>
                        <p class="mt-1 text-sm text-gray-600">{{ $product->name }}</p>
                    </div>
                    <x-shop.button type="button" variant="ghost" size="icon"
                        x-on:click="$dispatch('close-modal', '{{ $modalName }}')" aria-label="Đóng"
                        class="text-2xl leading-none text-gray-500 hover:bg-gray-100">
                        &times;
                    </x-shop.button>
                </div>

                <form method="POST" action="{{ route('checkout.buy-now') }}"
                    x-bind:action="purchaseIntent === 'cart' ? cartAction : buyNowAction" class="space-y-4">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}" />
                    <input type="hidden" name="quantity" value="1" />
                    <input type="hidden" name="variant_id" x-bind:value="selectedVariantId" />

                    <x-shop.variant-groups />

                    <template x-if="optionsReady && !useGroups">
                        <fieldset class="min-w-0">
                            <legend class="mb-2 text-sm font-medium">Phân loại sản phẩm</legend>
                            <div class="grid auto-rows-fr grid-cols-1 gap-2 sm:grid-cols-2">
                                <template x-for="variant in variants" :key="variant.id">
                                    <x-shop.button type="button" variant="secondary" size="sm"
                                        x-on:click="selectVariant(variant.id)"
                                        x-bind:style="variantStyle(variant)"
                                        x-bind:aria-pressed="selectedVariantId === variant.id" x-bind:class="selectedVariantId === variant.id
                                        ? 'border-indigo-600 bg-indigo-50 text-indigo-700'
                                        : 'border-gray-300 text-gray-700 hover:border-indigo-500'"
                                        class="h-full w-full min-w-0 aria-pressed:ring-2 aria-pressed:ring-indigo-600 aria-pressed:ring-offset-2 flex items-start justify-between gap-3 border p-3 text-left">
                                        <span class="min-w-0 [overflow-wrap:anywhere]">
                                            <span class="block text-xs font-medium leading-tight sm:text-sm"
                                                x-text="variant.name"></span>
                                            <span class="mt-1 block text-xs text-current"
                                                x-text="variant.stock > 0 ? 'Còn hàng: ' + variant.stock : 'Hết hàng'"></span>
                                        </span>
                                        <x-shop.price tone="brand"
                                            class="whitespace-nowrap !text-current text-xs font-semibold sm:text-sm"
                                            x-text="variant.price"></x-shop.price>
                                    </x-shop.button>
                                </template>
                            </div>
                        </fieldset>
                    </template>

                    <p x-show="selectedVariantId !== null && selectedVariant?.stock < 1" class="text-sm text-amber-700">
                        Phân loại này đã hết hàng, vui lòng chọn phân loại còn hàng.
                    </p>

                    <p x-show="selectedVariantId === null" class="text-sm text-amber-700">
                        Vui lòng chọn phân loại trước khi tiếp tục.
                    </p>

                    <x-shop.button type="submit" size="sm"
                        x-bind:disabled="selectedVariantId === null || selectedVariant.stock < 1"
                        class="w-full disabled:bg-gray-300 disabled:text-gray-600">
                        <span x-text="purchaseIntent === 'cart' ? 'Thêm vào giỏ' : 'Tiếp tục thanh toán'">Tiếp tục thanh
                            toán</span>
                    </x-shop.button>
                </form>
            </div>
        </x-modal>
        @else
        @if ($buyNowVariants->isNotEmpty() && $buyNowVariants->first()['stock'] < 1) <x-shop.button type="button"
            disabled size="sm" class="w-full disabled:bg-gray-300 disabled:text-gray-600">
            Hết hàng
            </x-shop.button>
            @else
            <div class="flex items-stretch gap-1 sm:gap-2">
                <form method="POST" action="{{ route('cart.store') }}" class="shrink-0">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}" />
                    <input type="hidden" name="quantity" value="1" />
                    @if ($buyNowVariants->isNotEmpty())
                    <input type="hidden" name="variant_id" value="{{ $buyNowVariants->first()['id'] }}" />
                    @endif
                    <x-shop.button type="submit" variant="secondary" size="icon" aria-label="Thêm nhanh vào giỏ"
                        title="Thêm nhanh vào giỏ"
                        class="!w-9 border-indigo-600 text-indigo-600 hover:bg-indigo-50 sm:!w-10">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                        </svg>
                    </x-shop.button>
                </form>
                <form method="POST" action="{{ route('checkout.buy-now') }}" class="min-w-0 w-full flex-1 sm:w-auto">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}" />
                    <input type="hidden" name="quantity" value="1" />
                    @if ($buyNowVariants->isNotEmpty())
                    <input type="hidden" name="variant_id" value="{{ $buyNowVariants->first()['id'] }}" />
                    @endif
                    <x-shop.button type="submit" size="sm" class="w-full !px-0.5 !text-[11px] sm:!text-sm">
                        Mua ngay
                    </x-shop.button>
                </form>
            </div>
            @endif
            @endif
    </div>
</article>