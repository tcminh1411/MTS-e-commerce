{{-- Biểu mẫu yêu cầu trả hàng cho đơn hàng. --}}
@extends ('layouts.storefront')
@section ('title', 'Yêu cầu trả hàng - ' . $order->order_number)

@section ('content')
    <div class="max-w-2xl mx-auto">
        <div class="mb-4">
            <a
                href="{{ route('orders.show', $order) }}"
                class="inline-flex items-center gap-1 text-indigo-600 hover:underline text-sm"
            >
                <x-icons.arrow direction="left" />
                <span>Chi tiết đơn hàng</span>
            </a>
        </div>

        <div class="rounded-xl bg-white p-4 shadow sm:p-6">
            <x-shop.section-title title="Yêu cầu trả hàng" level="h1" class="mb-2" />
            <p class="text-sm text-gray-600 mb-6">
                Đơn hàng:
                <span
                    class="font-mono font-medium"
                    >{{ $order->order_number }}</span
                >
                &nbsp;|&nbsp; Tổng:
                <x-shop.price class="font-medium">{{ number_format($order->total, 0, ',', '.') }} ₫</x-shop.price>
            </p>

            <form
                method="POST"
                action="{{ route('orders.return.store', $order) }}"
            >
                @csrf

                <label for="reason" class="block font-medium mb-2">
                    Lý do trả hàng <span class="text-red-500">*</span>
                </label>
                <textarea
                    id="reason"
                    name="reason"
                    rows="6"
                    maxlength="2000"
                    required
                    placeholder="Ví dụ: Sản phẩm bị lỗi, giao sai mẫu, không đúng mô tả..."
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('reason') border-red-500 @enderror"
                    >{{ old('reason') }}</textarea
                >

                @error ('reason')
                    <div class="text-red-600 text-sm mt-1">{{ $message }}</div>
                @enderror

                <div class="text-xs text-gray-500 mt-2">
                    Tối thiểu 10 ký tự, tối đa 2000 ký tự.
                </div>

                <div class="flex gap-3 mt-6">
                    <x-shop.button type="submit">
                        Gửi yêu cầu
                    </x-shop.button>
                    <x-shop.button href="{{ route('orders.show', $order) }}" variant="secondary">
                        Hủy
                    </x-shop.button>
                </div>
            </form>

            <div
                class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl text-sm text-yellow-800"
            >
                💡 Sau khi gửi, yêu cầu sẽ ở trạng thái
                <strong>Chờ xử lý</strong>. Bộ phận CSKH sẽ liên hệ với bạn qua
                số điện thoại đã cung cấp.
            </div>
        </div>
    </div>
@endsection
