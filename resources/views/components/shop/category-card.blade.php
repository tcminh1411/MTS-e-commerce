@props([
'category',
])

<a href="{{ route('products.index', ['category' => $category->slug]) }}"
    {{ $attributes->class('bg-white rounded-xl overflow-hidden border border-gray-300 shadow-sm hover:border-indigo-400 hover:shadow-md transition group') }}>
    <div class="flex aspect-square w-full items-center justify-center overflow-hidden bg-white p-2 sm:p-5">
        @if ($category->image_url_full)
        @php $srcset = \App\Support\CatalogImage::srcset($category->image_url_full); @endphp
        <img src="{{ $category->image_url_full }}" alt=""
            @if ($srcset) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 160px, (min-width: 768px) 23vw, 32vw" @endif loading="lazy" decoding="async"
            class="h-full w-full rounded-lg object-contain transition-transform duration-500 ease-out group-hover:scale-110" />
        @else
        <div class="flex h-full w-full items-center justify-center text-xs text-gray-600">
            No image
        </div>
        @endif
    </div>
    <hr>
    <div class="mt-1 p-1 text-center sm:p-2">
        <div class="line-clamp-2 text-[11px] font-medium leading-tight sm:text-xs">{{ $category->name }}</div>
    </div>
</a>