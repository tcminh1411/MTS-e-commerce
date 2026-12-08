{{-- Mẫu giao diện chi tiết đơn hàng phía cửa hàng. --}}
@extends ('layouts.storefront')
@section ('title', 'Đơn hàng ' . $order->order_number)

@section ('content')
    <div class="max-w-4xl mx-auto">
        <div class="mb-4">
            <a
                href="{{ route('orders.index') }}"
                class="inline-flex items-center gap-1 text-indigo-600 hover:underline text-sm"
            >
                <x-icons.arrow direction="left" />
                <span>Danh sách đơn hàng</span>
            </a>
        </div>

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
    'refunded' => ['label' => 'Đã hoàn tiền', 'class' => 'bg-yellow-50 text-ink ring-1 ring-inset ring-yellow-500'],
    ];
    $st = $statusLabels[$order->status] ?? ['label' => $order->status, 'class' => 'bg-gray-100 text-gray-800'];
    $pm = $paymentLabels[$order->payment_status] ?? ['label' => $order->payment_status, 'class' => 'bg-gray-100
    text-gray-800'];
    $existingReviews = $order->reviews->keyBy('product_id');
    $needsReview = $order->status === 'completed'
        && $order->items->contains(fn ($item) => $item->product_id && ! $existingReviews->has($item->product_id));
    @endphp

        {{-- Header --}}
        <div class="mb-6 rounded-xl bg-white p-4 shadow sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="text-base text-gray-500">Mã đơn hàng</div>
                    <div class="text-xl font-mono font-bold">
                        {{ $order->order_number }}
                    </div>
                    <div class="text-base text-gray-500 mt-1">
                        Đặt lúc: {{ $order->placed_at?->format('d/m/Y H:i') }}
                    </div>
                </div>
                <div class="flex flex-col gap-2 items-end">
                    <x-shop.badge class="{{ $st['class'] }}">
                        {{ $st['label'] }}
                    </x-shop.badge>
                    <x-shop.badge class="{{ $pm['class'] }}">
                        {{ $pm['label'] }}
                    </x-shop.badge>
                    @if ($canConfirmReceipt)
                        <form
                            method="POST"
                            action="{{ route('orders.confirm-received', $order) }}"
                            data-confirm="Bạn xác nhận đã nhận được hàng?"
                            data-confirm-title="Xác nhận nhận hàng"
                            data-confirm-ok="Đã nhận hàng"
                        >
                            @csrf
                            @method('PATCH')
                            <x-shop.button type="submit" variant="primary" size="sm"
                                class="bg-green-600 hover:bg-green-700">
                                Xác nhận đã nhận hàng
                            </x-shop.button>
                        </form>
                    @endif
                    @if ($canCancel)
                        <form
                            method="POST"
                            action="{{ route('orders.cancel', $order) }}"
                            data-confirm="Bạn có chắc muốn hủy đơn hàng này?"
                            data-confirm-title="Hủy đơn hàng"
                            data-confirm-ok="Hủy đơn"
                            data-confirm-tone="danger"
                        >
                            @csrf
                            <x-shop.button type="submit" variant="secondary" size="sm"
                                class="border-red-200 bg-red-50 text-red-700 hover:bg-red-100">
                                Hủy đơn hàng
                            </x-shop.button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        @if ($needsReview)
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-100 bg-indigo-50 p-4">
                <p class="text-sm text-indigo-900">
                    Đơn hàng đã hoàn thành. Chia sẻ cảm nhận của bạn về sản phẩm nhé.
                </p>
                <x-shop.button href="#order-products">
                    Đánh giá sản phẩm
                </x-shop.button>
            </div>
        @endif

        {{-- Người nhận + Thanh toán --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Người nhận" class="mb-3" />
                <dl class="space-y-2 text-base">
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

            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Thanh toán & Vận chuyển" class="mb-3" />
                <dl class="space-y-2 text-base">
                    <div>
                        <span class="text-gray-500">Phương thức:</span>
                        <span class="font-medium">
                            @if ($order->payment_method === 'cod')
                                COD
                            @elseif ($order->payment_method === 'vnpay')
                                VNPay
                            @else
                                {{ $order->payment_method }}
                            @endif
                        </span>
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

        {{-- Items --}}
        <div id="order-products" class="mb-6 rounded-xl bg-white p-4 shadow sm:p-6">
            <x-shop.section-title title="Sản phẩm" class="mb-4" />
            @if ($order->status !== 'completed')
                <p class="mb-4 text-sm text-gray-500">
                    Bạn có thể đánh giá sản phẩm sau khi đơn hàng hoàn thành.
                </p>
            @endif
            <table class="w-full text-base">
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
                                    <div class="text-gray-500 text-sm">
                                        {{ $item->variant_name }}
                                    </div>
                                @endif
                                @if ($item->sku)
                                    <div class="text-gray-400 text-sm">
                                        SKU: {{ $item->sku }}
                                    </div>
                                @endif
                                @if ($order->status === 'completed' && $item->product_id)
                                    @php $rev = $existingReviews[$item->product_id] ?? null; @endphp
                                    @if ($rev)
                                        @if ($rev->is_visible)
                                            <div
                                                class="text-yellow-500 text-xs mt-1"
                                            >
                                                <x-rating-stars :rating="$rev->rating" size="h-3.5 w-3.5" class="align-middle" />
                                                <span class="text-gray-500"
                                                    >(đã đánh giá)</span
                                                >
                                            </div>
                                        @else
                                            <div
                                                class="text-red-500 text-xs mt-1"
                                            >
                                                Đánh giá đã bị ẩn
                                            </div>
                                        @endif
                                    @else
                                        <x-shop.button
                                            href="{{ route('orders.reviews.create', ['order' => $order, 'product_id' => $item->product_id]) }}"
                                            variant="ghost" size="sm"
                                            class="mt-2 text-indigo-700 bg-indigo-50 hover:bg-indigo-100">
                                            <x-icon name="star" /> Viết đánh giá
                                        </x-shop.button>
                                    @endif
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
                <tfoot class="block text-base md:table-footer-group">
                    <tr class="grid grid-cols-2 gap-3 md:table-row">
                        <td colspan="3" class="col-span-1 block pt-3 text-left text-gray-600 md:col-span-3 md:table-cell md:text-right">
                            Tạm tính:
                        </td>
                        <td class="block pt-3 text-left md:table-cell md:text-right">
                            <x-shop.price class="font-normal">{{ number_format($order->subtotal, 0, ',', '.') }} ₫</x-shop.price>
                        </td>
                    </tr>
                    @if ($order->discount_amount > 0)
                        <tr class="grid grid-cols-2 gap-3 md:table-row">
                            <td colspan="3" class="col-span-1 block text-left text-gray-600 md:col-span-3 md:table-cell md:text-right">
                                Giảm giá:
                            </td>
                            <td class="block text-left text-red-600 md:table-cell md:text-right">
                                <x-shop.price tone="sale" class="font-normal">-{{ number_format($order->discount_amount, 0, ',', '.') }} ₫</x-shop.price>
                            </td>
                        </tr>
                    @endif
                    <tr class="grid grid-cols-2 gap-3 md:table-row">
                        <td colspan="3" class="col-span-1 block text-left text-gray-600 md:col-span-3 md:table-cell md:text-right">
                            Phí vận chuyển:
                        </td>
                        <td class="block text-left md:table-cell md:text-right">
                            <x-shop.price class="font-normal">{{ number_format($order->shipping_fee, 0, ',', '.') }} ₫</x-shop.price>
                        </td>
                    </tr>
                    <tr class="grid grid-cols-2 gap-3 text-base font-bold md:table-row">
                        <td colspan="3" class="col-span-1 block pt-2 text-left md:col-span-3 md:table-cell md:text-right">Tổng cộng:</td>
                        <td class="block pt-2 text-left text-indigo-700 md:table-cell md:text-right">
                            <x-shop.price tone="brand">{{ number_format($order->total, 0, ',', '.') }} ₫</x-shop.price>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Timeline --}}
        @if ($order->statusHistory->isNotEmpty())
            <div class="mb-6 rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Lịch sử trạng thái" class="mb-4" />
                <ol class="relative border-l-2 border-gray-200 ml-2">
                    @foreach ($order->statusHistory as $h)
                        @php
            $hSt = $statusLabels[$h->to_status] ?? ['label' => $h->to_status, 'class' => 'bg-gray-100 text-gray-800'];
            @endphp
                        <li class="ml-6 mb-5 last:mb-0">
                            <span
                                class="absolute -left-[9px] mt-1 w-4 h-4 rounded-full bg-indigo-500 border-2 border-white"
                            ></span>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-shop.badge class="{{ $hSt['class'] }}">
                                    {{ $hSt['label'] }}
                                </x-shop.badge>
                                <span
                                    class="text-xs text-gray-500"
                                    >{{ $h->created_at->format('d/m/Y H:i') }}</span
                                >
                            </div>
                            @if ($h->note)
                                <div class="text-sm text-gray-700 mt-1">
                                    {{ $h->note }}
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif

        @if ($order->note)
            <div class="mb-6 rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Ghi chú" class="mb-2" />
                <p class="text-sm text-gray-700">{{ $order->note }}</p>
            </div>
        @endif
        {{-- Yêu cầu trả hàng: chỉ hiện khi đơn completed và chưa có return --}}
        @if ($order->status === 'completed' && ! $order->returnRequest)
            <div class="mb-6 rounded-xl bg-white p-4 text-center shadow sm:p-6">
                <p class="text-sm text-gray-600 mb-3">Có vấn đề với đơn hàng?</p>
                <x-shop.button href="{{ route('orders.return.create', $order) }}" variant="secondary"
                    class="border-red-200 bg-red-50 text-red-700 hover:bg-red-100">
                    <x-icons.arrow direction="left" />
                    <span>Yêu cầu trả hàng</span>
                </x-shop.button>
            </div>
        @endif

        {{-- Trạng thái return nếu đã có --}}
        @if ($order->returnRequest)
            @php
    $rLabels = [
    'pending' => ['Chờ xử lý', 'bg-yellow-300 text-ink'],
    'approved' => ['Đã chấp nhận', 'bg-orange-100 text-orange-800'],
    'rejected' => ['Đã từ chối', 'bg-red-600 text-white'],
    'refunded' => ['Đã hoàn tiền', 'bg-neutral-800 text-white'],
    ];
    $rInfo = $rLabels[$order->returnRequest->status] ?? [$order->returnRequest->status, 'bg-gray-100 text-gray-800'];
    @endphp
            <div class="mb-6 rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Yêu cầu trả hàng" class="mb-3" />
                <div class="text-base space-y-2">
                    <div>
                        <span class="text-gray-500">Trạng thái:</span>
                        <x-shop.badge class="{{ $rInfo[1] }}">
                            {{ $rInfo[0] }}
                        </x-shop.badge>
                    </div>
                    <div>
                        <span class="text-gray-500">Lý do:</span>
                        <span
                            class="text-gray-800"
                            >{{ $order->returnRequest->reason }}</span
                        >
                    </div>
                    @if ($order->returnRequest->admin_note)
                        <div>
                            <span class="text-gray-500">Phản hồi từ shop:</span>
                            <span
                                class="text-gray-800"
                                >{{ $order->returnRequest->admin_note }}</span
                            >
                        </div>
                    @endif
                    @if ($order->returnRequest->refund_amount)
                        <div>
                            <span class="text-gray-500">Số tiền hoàn:</span>
                            <x-shop.price tone="success">{{ number_format($order->returnRequest->refund_amount, 0, ',', '.') }} ₫</x-shop.price>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        <div class="flex flex-wrap gap-3 justify-center mt-6">
            <x-shop.button href="{{ route('orders.invoice', $order) }}" variant="secondary" target="_blank">
                🖨 In hóa đơn
            </x-shop.button>
            <x-shop.button href="{{ route('products.index') }}">
                Tiếp tục mua sắm
            </x-shop.button>
        </div>
    </div>
@endsection
