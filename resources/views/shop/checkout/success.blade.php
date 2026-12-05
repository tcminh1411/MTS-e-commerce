{{-- Xác nhận đơn hàng sau khi đặt thành công. --}}
@extends ('layouts.storefront')

@section ('title', 'Đặt hàng thành công')

@section ('content')
    <div class="mx-auto max-w-4xl px-3 py-5 sm:px-4 sm:py-8">
        <div
            class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-center sm:p-6"
        >
            <div class="text-5xl mb-3">✅</div>
            <h1 class="text-2xl font-bold text-green-800 mb-2">
                Đặt hàng thành công!
            </h1>
            <p class="text-gray-700">
                Mã đơn hàng của bạn:
                <span
                    class="font-mono font-bold text-lg"
                    >{{ $order->order_number }}</span
                >
            </p>
            <p class="text-sm text-gray-600 mt-2">
                Đặt lúc: {{ $order->placed_at?->format('d/m/Y H:i') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            {{-- Thông tin người nhận --}}
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Người nhận" class="mb-3" />
                <dl class="space-y-2 text-sm">
                    <div>
                        <span class="text-gray-500">Họ tên:</span>
                        <span
                            class="font-medium"
                            >{{ $order->recipient_name }}</span
                        >
                    </div>
                    <div>
                        <span class="text-gray-500">SĐT:</span>
                        <span
                            class="font-medium"
                            >{{ $order->recipient_phone }}</span
                        >
                    </div>
                    @if ($order->recipient_email)
                        <div>
                            <span class="text-gray-500">Email:</span>
                            <span
                                class="font-medium"
                                >{{ $order->recipient_email }}</span
                            >
                        </div>
                    @endif
                    <div>
                        <span class="text-gray-500">Địa chỉ:</span>
                        <span
                            class="font-medium"
                            >{{ $order->shipping_address }}</span
                        >
                    </div>
                </dl>
            </div>

            {{-- Thông tin thanh toán + vận chuyển --}}
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Thanh toán & Vận chuyển" class="mb-3" />
                <dl class="space-y-2 text-sm">
                    <div>
                        <span class="text-gray-500">Phương thức:</span>
                        <span class="font-medium">
                            @if ($order->payment_method === 'cod')
                                Thanh toán khi nhận hàng (COD)
                            @elseif ($order->payment_method === 'vnpay')
                                VNPay
                            @else
                                {{ $order->payment_method }}
                            @endif
                        </span>
                    </div>
                    <div>
                        <span class="text-gray-500">Trạng thái:</span>
                        <x-shop.badge variant="warning">
                            {{ $order->status }}
                        </x-shop.badge>
                    </div>
                    <div>
                        <span class="text-gray-500">Thanh toán:</span>
                        <x-shop.badge>
                            {{ $order->payment_status }}
                        </x-shop.badge>
                    </div>
                    <div>
                        <span class="text-gray-500">Vận chuyển:</span>
                        <span
                            class="font-medium"
                            >{{ $order->shipping_rate_name }}</span
                        >
                    </div>
                    @if ($order->shippingZone)
                        <div>
                            <span class="text-gray-500">Khu vực:</span>
                            <span
                                class="font-medium"
                                >{{ $order->shippingZone->name }}</span
                            >
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Chi tiết items --}}
        <div class="mb-6 rounded-xl bg-white p-4 shadow sm:p-6">
            <x-shop.section-title title="Sản phẩm" class="mb-4" />
            <table class="w-full text-sm">
                <thead class="hidden md:table-header-group">
                    <tr class="text-left border-b">
                        <th class="pb-2">Sản phẩm</th>
                        <th class="pb-2 text-right">Đơn giá</th>
                        <th class="pb-2 text-center">SL</th>
                        <th class="pb-2 text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group">
                    @foreach ($order->items as $item)
                        <tr class="grid grid-cols-2 gap-x-3 gap-y-2 border-b py-3 last:border-0 md:table-row md:py-0">
                            <td class="col-span-2 block py-0 md:table-cell md:py-2">
                                <div class="break-words font-medium leading-tight">
                                    {{ $item->product_name }}
                                </div>
                                @if ($item->variant_name)
                                    <div class="text-gray-500 text-xs">
                                        {{ $item->variant_name }}
                                    </div>
                                @endif
                                @if ($item->sku)
                                    <div class="text-gray-400 text-xs">
                                        SKU: {{ $item->sku }}
                                    </div>
                                @endif
                            </td>
                            <td class="block py-0 text-left md:table-cell md:py-2 md:text-right">
                                <span class="mb-1 block text-[11px] text-gray-500 md:hidden">Đơn giá</span>
                                <x-shop.price class="font-normal">{{ number_format($item->unit_price, 0, ',', '.') }} ₫</x-shop.price>
                            </td>
                            <td class="block py-0 text-left md:table-cell md:py-2 md:text-center">
                                <span class="mb-1 block text-[11px] text-gray-500 md:hidden">Số lượng</span>
                                {{ $item->quantity }}
                            </td>
                            <td class="block py-0 text-left font-medium md:table-cell md:py-2 md:text-right">
                                <span class="mb-1 block text-[11px] font-normal text-gray-500 md:hidden">Thành tiền</span>
                                <x-shop.price class="font-medium">{{ number_format($item->line_total, 0, ',', '.') }} ₫</x-shop.price>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="block text-sm md:table-footer-group">
                    <tr class="grid grid-cols-2 gap-3 md:table-row">
                        <td colspan="3" class="col-span-1 pt-3 text-left text-gray-600 md:col-span-3 md:text-right">
                            Tạm tính:
                        </td>
                        <td class="block pt-3 text-left md:table-cell md:text-right">
                            <x-shop.price class="font-normal">{{ number_format($order->subtotal, 0, ',', '.') }} ₫</x-shop.price>
                        </td>
                    </tr>
                    @if ($order->discount_amount > 0)
                        <tr class="grid grid-cols-2 gap-3 md:table-row">
                            <td colspan="3" class="col-span-1 text-left text-gray-600 md:col-span-3 md:text-right">
                                Giảm giá:
                            </td>
                            <td class="block text-left text-red-600 md:table-cell md:text-right">
                                <x-shop.price tone="sale" class="font-normal">-{{ number_format($order->discount_amount, 0, ',', '.') }} ₫</x-shop.price>
                            </td>
                        </tr>
                    @endif
                    <tr class="grid grid-cols-2 gap-3 md:table-row">
                        <td colspan="3" class="col-span-1 text-left text-gray-600 md:col-span-3 md:text-right">
                            Phí vận chuyển:
                        </td>
                        <td class="block text-left md:table-cell md:text-right">
                            <x-shop.price class="font-normal">{{ number_format($order->shipping_fee, 0, ',', '.') }} ₫</x-shop.price>
                        </td>
                    </tr>
                    <tr class="grid grid-cols-2 gap-3 text-sm font-bold md:table-row">
                        <td colspan="3" class="col-span-1 pt-2 text-left md:col-span-3 md:text-right">Tổng cộng:</td>
                        <td class="block pt-2 text-left md:table-cell md:text-right">
                            <x-shop.price tone="brand">{{ number_format($order->total, 0, ',', '.') }} ₫</x-shop.price>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($order->note)
            <div class="mb-6 rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Ghi chú" class="mb-2" />
                <p class="text-sm text-gray-700">{{ $order->note }}</p>
            </div>
        @endif

        {{-- Actions --}}
        <div class="flex flex-wrap gap-3 justify-center">
            <x-shop.button href="{{ route('home') }}">
                Về trang chủ
            </x-shop.button>
            <x-shop.button href="{{ route('products.index') }}" variant="secondary">
                Tiếp tục mua sắm
            </x-shop.button>
            @auth
                {{-- Route orders.index sẽ có ở Ngày 4 - bọc Route::has để tránh lỗi --}}
                @if (Route::has('orders.index'))
                    <x-shop.button href="{{ route('orders.index') }}" variant="secondary">
                        Đơn hàng của tôi
                    </x-shop.button>
                @endif
            @endauth
        </div>

        @guest
            <div
                class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl text-sm text-yellow-800 text-center"
            >
                💡 Bạn đang đặt hàng với tư cách khách. Hãy lưu lại mã đơn
                <span
                    class="font-mono font-bold"
                    >{{ $order->order_number }}</span
                >
                để tra cứu sau này.
            </div>
        @endguest
    </div>
@endsection
