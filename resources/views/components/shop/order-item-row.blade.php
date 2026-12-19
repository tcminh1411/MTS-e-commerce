@props(['item', 'detailSize' => 'text-xs'])

<tr class="grid grid-cols-2 gap-x-3 gap-y-2 border-b py-3 last:border-0 md:table-row md:py-0">
    <td class="col-span-2 block py-0 md:table-cell md:py-2">
        <img src="{{ $item->product?->thumbnailFor($item->variant) ?? asset('images/product-placeholder.svg') }}"
            alt="" loading="lazy" class="float-left mr-2 mb-1 h-11 w-11 rounded-lg border border-gray-100 bg-white object-contain" />
        <div class="break-words font-medium leading-tight">
            {{ $item->product_name }}
        </div>
        @if ($item->variant_name)
        <div class="text-gray-500 {{ $detailSize }}">
            {{ $item->variant_name }}
        </div>
        @endif
        @if ($item->sku)
        <div class="text-gray-400 {{ $detailSize }}">
            SKU: {{ $item->sku }}
        </div>
        @endif
        {{ $slot }}
    </td>
    <td class="block py-0 text-left md:table-cell md:py-2 md:text-right">
        <span class="mb-1 block text-[11px] text-gray-500 md:hidden">Đơn giá</span>
        <x-shop.price class="font-normal">{{ number_format($item->unit_price, 0, ',', '.') }} ₫
        </x-shop.price>
    </td>
    <td class="block py-0 text-left md:table-cell md:py-2 md:text-center">
        <span class="mb-1 block text-[11px] text-gray-500 md:hidden">Số lượng</span>
        {{ $item->quantity }}
    </td>
    <td class="block py-0 text-left font-medium md:table-cell md:py-2 md:text-right">
        <span class="mb-1 block text-[11px] font-normal text-gray-500 md:hidden">Thành tiền</span>
        <x-shop.price class="font-medium">{{ number_format($item->line_total, 0, ',', '.') }} ₫
        </x-shop.price>
    </td>
</tr>
