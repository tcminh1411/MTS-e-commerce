{{-- Mẫu giao diện danh sách giỏ hàng phía cửa hàng. --}}
@extends(($ajaxOnly ?? false) ? 'partials.ajax-content' : 'layouts.storefront')
@section('title', 'Giỏ hàng')

@section('content')
<x-shop.section-title title="Giỏ hàng" level="h1" class="mb-6" />

@if ($cart->items->isEmpty())
<x-shop.empty-state>
    <p>Giỏ hàng trống.</p>
    <x-shop.button href="{{ route('products.index') }}" variant="ghost" size="sm">
        <span>Mua sắm ngay</span>
        <x-icons.arrow direction="right" />
    </x-shop.button>
</x-shop.empty-state>
@else
<div class="grid grid-cols-1 gap-6 md:grid-cols-3">
    <div class="overflow-hidden rounded-xl bg-white shadow-sm md:col-span-2">
        <table class="w-full text-sm">
            <thead class="hidden bg-gray-50 text-gray-600 md:table-header-group">
                <tr>
                    <th class="px-4 py-3 text-left">Sản phẩm</th>
                    <th class="px-4 py-3 text-right">Giá</th>
                    <th class="px-4 py-3 text-center">SL</th>
                    <th class="px-4 py-3 text-right">Tổng</th>
                    <th class="px-4 py-3 text-center">Hành động</th>
                </tr>
            </thead>

            <tbody class="block space-y-3 p-3 md:table-row-group md:space-y-0 md:p-0">
                @foreach ($cart->items as $item)
                <tr
                    class="relative grid grid-cols-2 items-center gap-x-3 gap-y-3 rounded-lg bg-white p-3 shadow-sm ring-1 ring-gray-100 md:table-row md:rounded-none md:p-0 md:shadow-none md:ring-0">

                    {{-- Sản phẩm --}}
                    <td class="col-span-2 block min-w-0 pr-9 md:table-cell md:px-4 md:py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <img src="{{ $item->product?->thumbnailFor($item->variant) ?? asset('images/product-placeholder.svg') }}"
                                alt="{{ $item->product?->name ?? 'Sản phẩm đã xóa' }}" loading="lazy" decoding="async"
                                class="h-12 w-12 shrink-0 rounded object-cover sm:h-14 sm:w-14" />

                            <div class="min-w-0">
                                @if ($item->product)
                                <a href="{{ route('products.show', $item->product->slug) }}"
                                    class="line-clamp-2 break-words font-medium leading-tight hover:text-indigo-600">
                                    {{ $item->product->name }}
                                </a>
                                @else
                                <span class="font-medium text-gray-500">
                                    Sản phẩm đã xóa
                                </span>
                                @endif

                                @if ($item->variant)
                                <div class="text-xs text-gray-500">
                                    {{ $item->variant->name }}
                                </div>
                                @elseif ($item->variant_id)
                                <div class="text-xs text-gray-500">
                                    Phân loại đã xóa
                                </div>
                                @endif

                                @if (!$item->variant)
                                <p class="mt-1 text-xs text-red-600">
                                    Phân loại không còn khả dụng.
                                    Vui lòng xóa sản phẩm khỏi giỏ.
                                </p>
                                @elseif ($item->variant->available_stock < $item->quantity)
                                    <p class="mt-1 text-xs text-red-600" aria-live="polite">
                                        @if ($item->variant->available_stock < 1) Hết hàng. Vui lòng xóa sản phẩm khỏi giỏ. @else
                                            Chỉ còn {{ $item->variant->available_stock }} sản phẩm. Vui lòng giảm số lượng. @endif
                                            </p>
                                            @endif
                            </div>
                        </div>
                    </td>

                    {{-- Đơn giá --}}
                    <td class="block min-w-0 text-left md:table-cell md:px-4 md:py-3 md:text-right">
                        <span class="mb-1 block text-[11px] text-gray-500 md:hidden">
                            Giá
                        </span>

                        <div class="flex min-h-8 items-center md:block">
                            <x-shop.price class="font-normal">
                                {{ number_format($item->unit_price) }}đ
                            </x-shop.price>
                        </div>
                    </td>

                    {{-- Số lượng --}}
                    <td class="block min-w-0 text-right md:table-cell md:px-4 md:py-3 md:text-center">
                        <span class="mb-1 block text-[11px] text-gray-500 md:hidden">
                            Số lượng
                        </span>

                        <form method="POST" action="{{ route('cart.update', $item) }}"
                            class="flex flex-wrap items-center justify-end gap-1 md:justify-center md:gap-2">

                            @csrf
                            @method('PATCH')

                            <input type="number" name="quantity" data-cart-quantity inputmode="numeric" required value="{{ $item->quantity }}" min="0"
                                max="{{ $item->variant ? min(99, $item->variant->available_stock) : 99 }}"
                                aria-label="Số lượng sản phẩm"
                                class="h-10 w-16 rounded-md border-gray-300 px-1 text-center text-base shadow-none md:text-sm" />

                            <x-shop.button data-cart-save type="submit" variant="ghost" size="icon" aria-label="Cập nhật số lượng"
                                title="Cập nhật số lượng" class="!h-8 !w-8 !min-h-0 !p-0 text-indigo-600">

                                <x-icons.arrow direction="refresh" />

                            </x-shop.button>

                            @error('quantity')
                            <span class="w-full text-center text-xs text-red-600" role="alert">
                                {{ $message }}
                            </span>
                            @enderror
                        </form>
                    </td>

                    {{-- Thành tiền --}}
                    <td
                        class="col-span-2 flex items-center justify-between border-t border-gray-100 pt-3 font-semibold md:table-cell md:border-0 md:px-4 md:py-3 md:text-right">

                        <span class="text-xs font-normal text-gray-500 md:hidden">
                            Thành tiền
                        </span>

                        <x-shop.price>
                            {{ number_format($item->line_total) }}đ
                        </x-shop.price>

                    </td>

                    {{-- Xóa sản phẩm --}}
                    <td class="absolute right-2 top-2 md:static md:table-cell md:px-2 md:py-3">
                        <form method="POST" action="{{ route('cart.destroy', $item) }}" class="flex justify-end"
                            data-undo="Đã xóa sản phẩm khỏi giỏ hàng." data-undo-duration="2000">

                            @csrf
                            @method('DELETE')

                            <x-shop.button type="submit" variant="ghost" size="icon" title="Xóa sản phẩm khỏi giỏ"
                                aria-label="Xóa sản phẩm khỏi giỏ"
                                class="!h-8 !w-8 !min-h-0 !p-0 text-red-500 hover:bg-red-50">

                                <x-icon name="x-mark" class="h-4 w-4" />
                            </x-shop.button>
                        </form>
                    </td>

                </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Thao tác giỏ hàng --}}
        <div class="flex flex-col gap-2 border-t px-3 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-4">

            <a href="{{ route('products.index') }}"
                class="inline-flex min-h-10 items-center gap-1 text-sm text-indigo-600">

                <x-icons.arrow direction="left" />
                <span>Tiếp tục mua</span>

            </a>

            <form method="POST" action="{{ route('cart.clear') }}"
                data-confirm="Bạn có chắc muốn xóa toàn bộ sản phẩm trong giỏ hàng?" data-confirm-title="Xóa giỏ hàng"
                data-confirm-ok="Xóa tất cả" data-confirm-tone="danger">
                @csrf
                @method('DELETE')

                <x-shop.button type="submit" variant="ghost" size="sm" class="text-red-500 hover:bg-red-50">

                    Xóa tất cả

                </x-shop.button>
            </form>
        </div>
    </div>

    {{-- Tóm tắt đơn hàng --}}
    <div class="h-fit rounded-xl bg-white p-4 shadow-sm sm:p-5">

        <x-shop.section-title title="Tóm tắt" class="mb-3" />

        <div class="flex justify-between gap-2 border-b py-2 text-sm">
            <span>Tạm tính ({{ $cart->total_quantity }} SP)</span>

            <x-shop.price class="font-normal">
                {{ number_format($cart->subtotal) }}đ
            </x-shop.price>
        </div>

        <div class="flex justify-between gap-2 border-b py-2 text-sm">
            <span>Phí vận chuyển</span>
            <span class="text-right text-gray-500">
                Tính ở checkout
            </span>
        </div>

        <div class="flex justify-between gap-2 py-3 text-base font-bold">
            <span>Tổng</span>

            <x-shop.price tone="sale" class="text-base font-bold">
                {{ number_format($cart->subtotal) }}đ
            </x-shop.price>
        </div>

        @if ($hasInsufficientStock)
        <p class="mt-4 text-sm text-red-600">
            Vui lòng cập nhật số lượng hoặc xóa mặt hàng
            hết hàng trước khi thanh toán.
        </p>

        <x-shop.button type="button" disabled size="lg" class="mt-4 w-full disabled:bg-gray-300 disabled:text-gray-500">

            Chưa thể thanh toán

        </x-shop.button>

        @elseif (Route::has('checkout.index'))

        <x-shop.button href="{{ route('checkout.index', ['from' => 'cart']) }}" size="lg" class="mt-4 w-full">
            Tiến hành thanh toán
        </x-shop.button>

        @else

        <x-shop.button type="button" disabled size="lg" class="mt-4 w-full disabled:bg-gray-300 disabled:text-gray-500"
            title="Chức năng đang phát triển">

            Thanh toán (đang phát triển)

        </x-shop.button>
        @endif
    </div>
</div>
@endif
@endsection