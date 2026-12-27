{{-- Mẫu giao diện danh sách đơn hàng phía cửa hàng. --}}
@extends ('layouts.storefront')
@section ('title', 'Đơn hàng của tôi')

@section ('content')
<div class="max-w-6xl mx-auto">
    <x-shop.section-title title="Đơn hàng của tôi" level="h1" class="mb-6" />

    @if ($orders->isEmpty())
    <x-shop.empty-state>
        <p>Bạn chưa có đơn hàng nào.</p>
        <x-shop.button href="{{ route('products.index') }}" variant="ghost" size="sm">
            <span>Khám phá ngay</span>
            <x-icons.arrow direction="right" />
        </x-shop.button>
    </x-shop.empty-state>
    @else
    @php
    $statusLabels = [
    'pending' => ['label' => 'Chờ xử lý', 'class' => 'bg-yellow-300 text-ink'],
    'confirmed' => ['label' => 'Đã xác nhận', 'class' => 'bg-orange-100 text-orange-800'],
    'shipping' => ['label' => 'Đang giao', 'class' => 'bg-orange-400 text-ink'],
    'completed' => ['label' => 'Hoàn thành', 'class' => 'bg-neutral-800 text-white'],
    'cancelled' => ['label' => 'Đã hủy', 'class' => 'bg-red-600 text-white'],
    ];
    $paymentLabels = [
    'unpaid' => ['label' => 'Chưa thanh toán', 'class' => 'bg-white text-gray-600 ring-1 ring-inset ring-gray-300'],
    'paid' => ['label' => 'Đã thanh toán', 'class' => 'bg-white text-indigo-700 ring-1 ring-inset ring-indigo-600'],
    'partially_refunded' => ['label' => 'Đã hoàn một phần', 'class' => 'bg-yellow-50 text-ink'],
    'refunded' => ['label' => 'Đã hoàn tiền', 'class' => 'bg-yellow-50 text-ink ring-1 ring-inset ring-yellow-500'],
    ];
    @endphp

    <div class="overflow-hidden">
        <table class="w-full text-base">
            <thead class="hidden bg-gray-50 border-b md:table-header-group">
                <tr class="text-left text-gray-600">
                    <th class="px-4 py-3">Mã đơn</th>
                    <th class="px-4 py-3">Ngày đặt</th>
                    <th class="px-4 py-3 text-center">Số món</th>
                    <th class="px-4 py-3 text-right">Tổng tiền</th>
                    <th class="px-4 py-3 text-center">Trạng thái</th>
                    <th class="px-4 py-3 text-center">Thanh toán</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="block md:table-row-group">
                @foreach ($orders as $order)
                @php
                $st = $statusLabels[$order->status] ?? ['label' => $order->status, 'class' => 'bg-gray-100
                text-gray-800'];
                $pm = $paymentLabels[$order->payment_status] ?? ['label' => $order->payment_status, 'class' =>
                'bg-gray-100 text-gray-800'];
                @endphp
                <tr
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 last:border-dashed hover:border-indigo-300 hover:bg-indigo-50/30 md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:hover:bg-gray-50 mt-3">
                    <td class="col-span-2 block min-w-0 px-0 py-0 font-mono font-medium md:table-cell md:px-4 md:py-3">
                        <span class="mb-1 block font-sans text-[11px] font-normal text-gray-500 md:hidden">Mã đơn</span>
                        {{ $order->order_number }}
                    </td>
                    <td class="block px-0 py-0 text-gray-600 md:table-cell md:whitespace-nowrap md:px-4 md:py-3">
                        <span class="mb-1 block text-[11px] text-gray-500 md:hidden">Ngày đặt</span>
                        {{ $order->placed_at?->format('d/m/Y H:i') }}
                    </td>
                    <td class="block px-0 py-0 text-left md:table-cell md:px-4 md:py-3 md:text-center">
                        <span class="mb-1 block text-[11px] text-gray-500 md:hidden">Số món</span>
                        {{ $order->items_count }}
                    </td>
                    <td
                        class="block px-0 py-0 text-left font-medium md:table-cell md:whitespace-nowrap md:px-4 md:py-3 md:text-right">
                        <span class="mb-1 block text-[11px] font-normal text-gray-500 md:hidden">Tổng tiền</span>
                        <x-shop.price class="font-medium">{{ number_format($order->total, 0, ',', '.') }} ₫
                        </x-shop.price>
                    </td>
                    <td class="block px-0 py-0 md:table-cell md:px-4 md:py-3 md:text-center">
                        <span class="mb-1 block text-[11px] text-gray-500 md:hidden">Trạng thái</span>
                        <x-shop.badge class="{{ $st['class'] }} w-32 justify-center !text-sm">
                            {{ $st['label'] }}
                        </x-shop.badge>
                    </td>
                    <td class="block px-0 py-0 md:table-cell md:px-4 md:py-3 md:text-center">
                        <span class="mb-1 block text-xs text-gray-500 md:hidden">Thanh toán</span>
                        <x-shop.badge class="{{ $pm['class'] }} w-32 justify-center !text-sm">
                            {{ $order->paymentLabel() }}
                        </x-shop.badge>
                    </td>
                    <td class="col-span-2 block px-0 py-0 text-left md:table-cell md:px-4 md:py-3 md:text-right">
                        @php
                        $reviewableProductIds = $order->items
                        ->pluck('product_id')
                        ->filter()
                        ->unique();
                        $reviewedProductIds = $order->reviews->pluck('product_id');
                        $needsReview = $order->status === 'completed'
                        && $reviewableProductIds->diff($reviewedProductIds)->isNotEmpty();
                        @endphp
                        <a href="{{ route('orders.show', $order) }}{{ $needsReview ? '#order-products' : '' }}"
                            class="inline-flex min-h-10 items-center text-indigo-600 hover:underline md:min-h-0 md:whitespace-nowrap">
                            {{ $needsReview ? 'Đánh giá sản phẩm' : 'Xem đơn hàng' }}
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</div>
@endsection