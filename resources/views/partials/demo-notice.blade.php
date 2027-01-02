@if (\App\Models\Order::where('order_number', 'DEMO-00001')->exists())
    <div role="note" class="bg-amber-100 px-3 py-2 text-center text-sm font-medium text-amber-950">
        Bản demo · Đơn hàng, doanh thu và đánh giá là dữ liệu mô phỏng.
    </div>
@endif
