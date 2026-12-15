{{-- Xác nhận đơn hàng sau khi đặt thành công. --}}
@extends ('layouts.storefront')

@section ('title', 'Đặt hàng thành công')

@section ('content')
<div class="mx-auto max-w-4xl px-3 py-5 sm:px-4 sm:py-8">
    <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 text-center sm:p-6">
        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
            <svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2 21 7v10l-9 5-9-5V7z M3 7l9 5 9-5 M12 12v10 M7.5 4.5l9 5V13" />
            </svg>
        </div>
        <h1 class="mb-2 text-xl font-semibold text-gray-900 sm:text-2xl">Đặt hàng thành công!</h1>
        <p class="text-sm text-gray-600">
            Mã đơn hàng
            <span class="inline-block max-w-full break-all font-mono font-semibold text-indigo-700">{{ $order->order_number }}</span>
        </p>
        <p class="mt-1 text-sm text-gray-500">
            Đặt lúc {{ $order->placed_at?->format('d/m/Y H:i') }}
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        {{-- Thông tin người nhận --}}
        <x-shop.content-card title="Người nhận">
            <dl class="space-y-2 text-sm">
                <x-shop.detail-row label="Họ tên:">
                    <span class="font-medium">{{ $order->recipient_name }}</span>
                </x-shop.detail-row>
                <x-shop.detail-row label="SĐT:">
                    <span class="font-medium">{{ $order->recipient_phone }}</span>
                </x-shop.detail-row>
                @if ($order->recipient_email)
                <x-shop.detail-row label="Email:">
                    <span class="font-medium">{{ $order->recipient_email }}</span>
                </x-shop.detail-row>
                @endif
                <x-shop.detail-row label="Địa chỉ:">
                    <span class="font-medium">{{ $order->shipping_address }}</span>
                </x-shop.detail-row>
            </dl>
        </x-shop.content-card>

        {{-- Thông tin thanh toán + vận chuyển --}}
        <x-shop.content-card title="Thanh toán & Vận chuyển">
            <dl class="space-y-2 text-sm">
                <x-shop.detail-row label="Phương thức:">
                    <span class="font-medium">
                        @if ($order->payment_method === 'cod')
                        Thanh toán khi nhận hàng (COD)
                        @elseif ($order->payment_method === 'vnpay')
                        VNPay
                        @else
                        {{ $order->payment_method }}
                        @endif
                    </span>
                </x-shop.detail-row>
                <x-shop.detail-row label="Trạng thái:">
                    <x-shop.badge variant="warning">
                        {{ $order->status }}
                    </x-shop.badge>
                </x-shop.detail-row>
                <x-shop.detail-row label="Thanh toán:">
                    <x-shop.badge>
                        {{ $order->payment_status }}
                    </x-shop.badge>
                </x-shop.detail-row>
                <x-shop.detail-row label="Vận chuyển:">
                    <span class="font-medium">{{ $order->shipping_rate_name }}</span>
                </x-shop.detail-row>
                @if ($order->shippingZone)
                <x-shop.detail-row label="Khu vực:">
                    <span class="font-medium">{{ $order->shippingZone->name }}</span>
                </x-shop.detail-row>
                @endif
            </dl>
        </x-shop.content-card>
    </div>

    {{-- Chi tiết items --}}
    <div class="mb-6 rounded-xl bg-white p-4 shadow sm:p-6">
        <x-shop.section-title title="Sản phẩm" class="mb-4" />
        <table class="w-full text-sm">
            <x-shop.order-items-head />
            <tbody class="block md:table-row-group">
                @foreach ($order->items as $item)
                <x-shop.order-item-row :item="$item" />
                @endforeach
            </tbody>
            <tfoot class="block text-sm md:table-footer-group">
                <tr class="grid grid-cols-2 gap-3 md:table-row">
                    <td colspan="3" class="col-span-1 pt-3 text-left text-gray-600 md:col-span-3 md:text-right">
                        Tạm tính:
                    </td>
                    <td class="block pt-3 text-left md:table-cell md:text-right">
                        <x-shop.price class="font-normal">{{ number_format($order->subtotal, 0, ',', '.') }} ₫
                        </x-shop.price>
                    </td>
                </tr>
                @if ($order->discount_amount > 0)
                <tr class="grid grid-cols-2 gap-3 md:table-row">
                    <td colspan="3" class="col-span-1 text-left text-gray-600 md:col-span-3 md:text-right">
                        Giảm giá:
                    </td>
                    <td class="block text-left text-red-600 md:table-cell md:text-right">
                        <x-shop.price tone="sale" class="font-normal">
                            -{{ number_format($order->discount_amount, 0, ',', '.') }} ₫</x-shop.price>
                    </td>
                </tr>
                @endif
                <tr class="grid grid-cols-2 gap-3 md:table-row">
                    <td colspan="3" class="col-span-1 text-left text-gray-600 md:col-span-3 md:text-right">
                        Phí vận chuyển:
                    </td>
                    <td class="block text-left md:table-cell md:text-right">
                        @if ($order->shipping_fee === 0)
                        <span class="font-medium text-green-600">{{ __('shipping.freeship') }}</span>
                        @else
                        <x-shop.price class="font-normal">
                            {{ number_format($order->shipping_fee, 0, ',', '.') }} ₫
                        </x-shop.price>
                        @endif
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
    <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl text-sm text-yellow-800 text-center">
        💡 Bạn đang đặt hàng với tư cách khách. Hãy lưu lại mã đơn
        <span class="font-mono font-bold">{{ $order->order_number }}</span>
        để tra cứu sau này.
    </div>
    @endguest
</div>
@endsection