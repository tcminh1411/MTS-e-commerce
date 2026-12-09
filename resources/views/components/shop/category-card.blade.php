@props([
    'category',
])

<a href="{{ route('products.index', ['category' => $category->slug]) }}"
    {{ $attributes->class('bg-white rounded-xl overflow-hidden border border-gray-300 shadow-sm hover:border-indigo-400 hover:shadow-md transition group') }}>
    <div class="aspect-square bg-gray-100 overflow-hidden">
        @if ($category->image_url_full)
            <img src="{{ $category->image_url_full }}" alt="{{ $category->name }}" loading="lazy" decoding="async"
                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-110" />
        @else
            <div class="w-full h-full flex items-center justify-center text-gray-300 text-xs">
                No image
            </div>
        @endif
    </div>
    <div class="p-1.5 text-center sm:p-2">
        <div class="line-clamp-2 text-[11px] font-medium leading-tight sm:text-xs">{{ $category->name }}</div>
    </div>
</a>
