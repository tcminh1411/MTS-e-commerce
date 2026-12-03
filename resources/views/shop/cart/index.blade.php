{{-- Mẫu giao diện danh sách giỏ hàng phía cửa hàng. --}}
@extends ('layouts.storefront')
@section ('title', 'Giỏ hàng')

@section ('content')
    <h1 class="text-2xl font-bold mb-6">Giỏ hàng</h1>

    @if ($cart->items->isEmpty())
        <div class="bg-white rounded-xl p-10 text-center text-gray-500">
            Giỏ hàng trống.
            <a
                href="{{ route('products.index') }}"
                class="inline-flex items-center gap-1 text-indigo-600 hover:underline"
            >
                <span>Mua sắm ngay</span>
                <x-icons.arrow direction="right" />
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div
                class="md:col-span-2 bg-white rounded-xl shadow-sm overflow-hidden"
            >
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left">Sản phẩm</th>
                            <th class="px-4 py-3 text-right">Giá</th>
                            <th class="px-4 py-3 text-center">SL</th>
                            <th class="px-4 py-3 text-right">Tổng</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($cart->items as $item)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img
                                            src="{{ $item->product?->thumbnail ?? asset('images/product-placeholder.svg') }}"
                                            alt="{{ $item->product?->name ?? 'Sản phẩm đã xóa' }}"
                                            class="w-14 h-14 object-cover rounded"
                                        />
                                        <div>
                                            @if ($item->product)
                                                <a
                                                    href="{{ route('products.show', $item->product->slug) }}"
                                                    class="font-medium hover:text-indigo-600"
                                                    >{{ $item->product->name }}</a
                                                >
                                            @else
                                                <span class="font-medium text-gray-500">
                                                    Sản phẩm đã xóa
                                                </span>
                                            @endif
                                            @if ($item->variant)
                                                <div
                                                    class="text-xs text-gray-500"
                                                >
                                                    {{ $item->variant->name }}
                                                </div>
                                            @elseif ($item->variant_id)
                                                <div class="text-xs text-gray-500">
                                                    Phân loại đã xóa
                                                </div>
                                            @endif
                                            @if (! $item->variant)
                                                <p class="mt-1 text-xs text-red-600">
                                                    Phân loại không còn khả dụng. Vui lòng xóa sản phẩm khỏi giỏ.
                                                </p>
                                            @elseif ($item->variant && $item->variant->stock < $item->quantity)
                                                <p class="mt-1 text-xs text-red-600" aria-live="polite">
                                                    @if ($item->variant->stock < 1)
                                                        Hết hàng. Vui lòng xóa sản phẩm khỏi giỏ.
                                                    @else
                                                        Chỉ còn {{ $item->variant->stock }} sản phẩm. Vui lòng giảm số lượng.
                                                    @endif
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    {{ number_format($item->unit_price) }}đ
                                </td>
                                <td class="px-4 py-3">
                                    <form
                                        method="POST"
                                        action="{{ route('cart.update', $item) }}"
                                        class="flex items-center justify-center gap-1"
                                    >
                                        @csrf
                                        @method ('PATCH')
                                        <input
                                            type="number"
                                            name="quantity"
                                            value="{{ $item->quantity }}"
                                            min="0"
                                            max="{{ $item->variant ? min(99, $item->variant->stock) : 99 }}"
                                            class="w-14 border rounded text-center px-2 py-1"
                                        />
                                        <button type="submit" aria-label="Cập nhật số lượng" title="Cập nhật số lượng"
                                            class="text-xs text-indigo-600">
                                            <x-icons.arrow direction="refresh" />
                                        </button>
                                        @error ('quantity')
                                            <span class="w-full text-center text-red-600 text-xs" role="alert">
                                                {{ $message }}
                                            </span>
                                        @enderror
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    {{ number_format($item->line_total) }}đ
                                </td>
                                <td class="px-2 py-3">
                                    <form
                                        method="POST"
                                        action="{{ route('cart.destroy', $item) }}"
                                    >
                                        @csrf
                                        @method ('DELETE')
                                        <button
                                            class="text-red-500 hover:underline text-xs"
                                        >
                                            ✕
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="px-4 py-3 border-t flex justify-between">
                    <a
                        href="{{ route('products.index') }}"
                        class="inline-flex items-center gap-1 text-indigo-600 text-sm"
                    >
                        <x-icons.arrow direction="left" />
                        <span>Tiếp tục mua</span>
                    </a>
                    <form method="POST" action="{{ route('cart.clear') }}">
                        @csrf
                        @method ('DELETE')
                        <button class="text-red-500 text-sm">Xoá tất cả</button>
                    </form>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-5 h-fit">
                <h2 class="font-semibold mb-3">Tóm tắt</h2>
                <div class="flex justify-between py-2 text-sm border-b">
                    <span>Tạm tính ({{ $cart->total_quantity }} SP)</span>
                    <span>{{ number_format($cart->subtotal) }}đ</span>
                </div>
                <div class="flex justify-between py-2 text-sm border-b">
                    <span>Phí vận chuyển</span>
                    <span class="text-gray-500">Tính ở checkout</span>
                </div>
                <div class="flex justify-between py-3 font-bold text-lg">
                    <span>Tổng</span>
                    <span class="text-red-600"
                        >{{ number_format($cart->subtotal) }}đ</span
                    >
                </div>
                @if ($hasInsufficientStock)
                    <p class="mt-4 text-sm text-red-600">
                        Vui lòng cập nhật số lượng hoặc xóa mặt hàng hết hàng trước khi thanh toán.
                    </p>
                    <button
                        disabled
                        class="block w-full text-center mt-4 px-4 py-3 rounded-lg bg-gray-300 text-gray-500 font-medium cursor-not-allowed"
                    >
                        Chưa thể thanh toán
                    </button>
                @elseif (Route::has('checkout.index'))
                    <a
                        href="{{ route('checkout.index') }}"
                        class="block text-center mt-4 px-4 py-3 rounded-lg bg-indigo-600 text-white font-medium hover:bg-indigo-700"
                    >
                        Tiến hành thanh toán
                    </a>
                @else
                    <button
                        disabled
                        class="block w-full text-center mt-4 px-4 py-3 rounded-lg bg-gray-300 text-gray-500 font-medium cursor-not-allowed"
                        title="Chức năng đang phát triển"
                    >
                        Thanh toán (đang phát triển)
                    </button>
                @endif
            </div>
        </div>
    @endif
@endsection
