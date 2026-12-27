@extends('layouts.storefront')
@section('title', 'Kết quả thanh toán VNPay')
@section('content')
    <section class="mx-auto my-8 max-w-xl rounded-xl bg-white p-6 shadow-sm">
        <h1 class="text-xl font-bold">Thanh toán đơn {{ $order->order_number }}</h1>
        <p role="status" class="my-4" id="vnpay-message">
            @if ($state === 'waiting')
                Đang chờ VNPay xác nhận. Vui lòng chưa thanh toán lại.
            @elseif ($state === 'review')
                Cửa hàng đã nhận thông tin giao dịch và đang đối soát. Vui lòng không thanh toán lại.
            @elseif ($state === 'failed')
                Giao dịch chưa thành công. Bạn có thể thử lại trong chi tiết đơn trước khi hết hạn.
            @elseif ($order->payment_status === 'partially_refunded')
                Đơn hàng đã được hoàn tiền một phần.
            @elseif ($order->status === 'cancelled')
                Đơn đã hủy. Nếu tài khoản đã bị trừ tiền, hãy liên hệ cửa hàng.
            @elseif ($order->payment_status === 'refunded')
                Đơn hàng đã được ghi nhận hoàn tiền.
            @else
                Thanh toán thành công.
            @endif
        </p>
        <a class="font-semibold text-indigo-700 underline" href="{{ route('orders.show', $order) }}">Xem chi tiết đơn hàng</a>
    </section>
    @if ($state === 'waiting')
        <script>
        (() => {
            const deadline = Date.now() + 30000;
            const timer = setInterval(async () => {
                if (Date.now() > deadline) return;
                try {
                    const response = await fetch(@json(route('vnpay.status', $order)), {
                        headers: {Accept: 'application/json'}, cache: 'no-store', signal: AbortSignal.timeout(2800)
                    });
                    if (response.ok && (await response.json()).state !== 'waiting') {
                        clearInterval(timer);
                        location.replace(@json(route('orders.show', $order)));
                    }
                } catch { /* Allow the next poll after a network interruption. */ }
            }, 3000);
            setTimeout(() => {
                clearInterval(timer);
                document.getElementById('vnpay-message').textContent =
                    'Chưa nhận được xác nhận. Hãy kiểm tra lại đơn hàng. Nếu đã bị trừ tiền, vui lòng không thanh toán lại.';
            }, 30000);
        })();
        </script>
    @endif
@endsection
