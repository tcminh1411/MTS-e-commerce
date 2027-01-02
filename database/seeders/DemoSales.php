<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\ShippingRate;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\CouponService;
use App\Services\ImportReceiptService;
use App\Services\InventoryService;
use App\Services\OrderRefundService;
use App\Services\OrderService;
use App\Services\StockReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class DemoSales
{
    public function __construct(private StockReservationService $holds, private InventoryService $inventory, private OrderService $orders, private OrderRefundService $refunds, private CouponService $coupons) {}

    public function generate(Collection $buyers, User $actor, CarbonImmutable $end): void
    {
        $variants = ProductVariant::with('product')->where('status', 'active')->whereHas('product', fn ($q) => $q->active())->orderBy('id')->get();
        if ($variants->count() < 40 || $variants->contains(fn ($v) => $v->created_at > now() || $v->product->created_at > now())) {
            throw new \LogicException('Cần ít nhất 40 biến thể đã tồn tại từ đầu kỳ mô phỏng.');
        }
        $warehouse = Warehouse::where('is_active', true)->firstOrFail();
        $supplier = Supplier::where('is_active', true)->first() ?? Supplier::create(['name' => 'Nhà phân phối demo', 'is_active' => true]);
        $imports = app(ImportReceiptService::class);
        $groups = $variants->groupBy('product_id')->values();
        $stock = $groups->slice(2)->flatten(1)->values();
        if ($stock->count() < 30) {
            throw new \LogicException('Không đủ SKU cho kịch bản bán hàng demo.');
        }
        // Leave the first product unavailable and the second almost sold out.
        $low = $groups[1];
        foreach ($low->concat($stock)->chunk(8) as $index => $batch) {
            Carbon::setTestNow($end->startOfMonth()->subMonths(12)->addHours($index * 6));
            $details = $batch->map(fn ($v) => [
                'product_variant_id' => $v->id,
                'quantity' => $low->contains($v) ? 2 : 40 + $v->id % 25,
                'unit_cost' => (int) ($v->cost_price ?: max(1, round(($v->sale_price ?: $v->price) * 0.7))),
            ])->all();
            $receipt = $imports->create(['warehouse_id' => $warehouse->id, 'supplier_id' => $supplier->id, 'details' => $details], $actor);
            $imports->confirm($receipt, $actor);
        }

        $offer = [
            'name' => 'Ưu đãi demo',
            'type' => 'percent',
            'value' => 10,
            'max_discount_amount' => 200000,
            'starts_at' => now(),
            'ends_at' => $end->addMonth(),
            'is_active' => true,
        ];
        $active = Coupon::create(['code' => 'DEMO10'] + $offer);
        $limited = Coupon::create(['code' => 'DEMO5', 'usage_limit' => 5] + $offer);
        Coupon::create(['code' => 'DEMOOLD', 'ends_at' => $end->subMonth()] + $offer);
        $rate = ShippingRate::whereHas('zone', fn ($q) => $q->where('code', 'MB'))->where('is_active', true)->orderBy('fee')->firstOrFail();
        $plan = [];
        $number = 0;
        foreach ([20, 26, 18, 23, 29, 24, 32, 25, 31, 35, 38, 15] as $month => $count) {
            $start = $end->startOfMonth()->subMonths(11 - $month);
            $span = $month === 11 ? $end->timestamp - $start->timestamp : $start->daysInMonth * 86400;
            for ($i = 0; $i < $count; $i++) {
                $placed = $start->addSeconds((int) ($span * ($i + 0.4) / $count));
                $plan[] = [$placed, ++$number % 7 === 0 && $placed->addMinutes(18) < $end ? 'cancelled' : 'completed'];
            }
        }
        foreach (['shipping' => 29, 'confirmed' => 21, 'pending' => 14] as $status => $count) {
            for ($i = 1; $i <= $count; $i++) {
                $plan[] = [$end->subMinutes($i * ($status === 'shipping' ? 110 : 17)), $status];
            }
        }
        usort($plan, fn ($a, $b) => $a[0] <=> $b[0]);
        foreach ($plan as $i => [$time,$status]) {
            $n = $i + 1;
            $items = collect([$stock[$i % $stock->count()]]);
            if ($n % 3 === 0) {
                $items->push($stock[($i + 7) % $stock->count()]);
            }
            $coupon = $n <= 5 ? $limited : ($n % 6 === 0 ? $active : null);
            $eligible = $buyers->filter(fn ($buyer) => $buyer->created_at <= $time)->values();
            $this->sale($n, $eligible[$i % $eligible->count()], $items, $status, $time, $end, $coupon, $rate, $warehouse->id);
        }
    }

    private function sale(int $n, User $buyer, Collection $items, string $status, CarbonImmutable $placed, CarbonImmutable $end, ?Coupon $coupon, ShippingRate $rate, int $warehouse): void
    {
        Carbon::setTestNow($placed);
        $lines = $items->map(function ($v) use ($n) {
            $price = (int) ($v->sale_price ?? $v->price);
            $quantity = $n % 11 === 0 ? 2 : 1;

            return [
                'product_id' => $v->product_id,
                'variant_id' => $v->id,
                'sku' => $v->sku,
                'product_name' => $v->product->name,
                'variant_name' => $v->name,
                'unit_price' => $price,
                'quantity' => $quantity,
                'line_total' => $price * $quantity,
            ];
        });
        $subtotal = $lines->sum('line_total');
        $discount = $coupon?->calcDiscount($subtotal) ?? 0;
        $online = $n % 5 < 2 && $status !== 'pending';
        $order = Order::create([
            'order_number' => sprintf('DEMO-%05d', $n),
            'user_id' => $buyer->id,
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_method' => $online ? 'vnpay' : 'cod',
            'subtotal' => $subtotal,
            'coupon_code' => $coupon?->code,
            'discount_amount' => $discount,
            'shipping_fee' => $rate->fee,
            'shipping_zone_id' => $rate->zone_id,
            'shipping_rate_id' => $rate->id,
            'shipping_rate_name' => $rate->name,
            'total' => $subtotal - $discount + $rate->fee,
            'recipient_name' => $buyer->full_name,
            'recipient_email' => $buyer->email,
            'recipient_phone' => $buyer->phone,
            'shipping_address' => 'Địa chỉ mô phỏng, Hà Nội',
            'placed_at' => $placed,
        ]);
        $order->items()->createMany($lines);
        $order->statusHistory()->create(['to_status' => 'pending', 'changed_by_user_id' => $buyer->id, 'note' => 'Đơn mô phỏng']);
        $this->holds->reserve($order, $order->items, $this->holds->lockWarehouses());
        if ($coupon) {
            $this->coupons->recordUsage($coupon, $order, $buyer);
        }
        if ($online) {
            $base = ['amount' => $order->total, 'expires_at' => $placed->addMinutes(15)];
            if ($n % 10 === 0 && $status !== 'cancelled') {
                $order->payments()->create([
                    'reference' => "DEMO-$n-A",
                    'status' => 'failed',
                    'response_code' => '24',
                    'gateway_status' => '02',
                    'received_at' => $placed->addSeconds(10)->min($end),
                ] + $base);
                Carbon::setTestNow($placed->addSeconds(15)->min($end));
            }
            $paid = $status !== 'cancelled';
            $payment = $order->payments()->create(['reference' => "DEMO-$n-B"] + $base);
            Carbon::setTestNow($placed->addSeconds($paid ? 45 : 901)->min($end));
            $payment->update([
                'status' => $paid ? 'paid' : 'expired',
                'response_code' => $paid ? '00' : null,
                'gateway_status' => $paid ? '00' : null,
                'received_at' => $paid ? now() : null,
            ]);
            if ($paid) {
                $order->update(['payment_status' => 'paid']);
            }
        }
        if ($status === 'pending') {
            return;
        }
        if ($status === 'cancelled') {
            Carbon::setTestNow($placed->addMinutes(18)->min($end));
            $this->holds->release($order);
            $this->transition($order, 'cancelled');

            return;
        }
        Carbon::setTestNow($placed->addMinutes(8)->min($end));
        $this->transition($order, 'confirmed');
        if ($status === 'confirmed') {
            return;
        }
        Carbon::setTestNow($placed->addMinutes(50)->min($end));
        $this->inventory->deduct($order, $warehouse);
        $this->orders->snapshotCostAtShipping($order);
        $this->transition($order, 'shipping');
        if ($status === 'shipping') {
            return;
        }
        Carbon::setTestNow($placed->addHours(22 + $n % 36)->min($end));
        $this->transition($order, 'completed');
        if (! $online && $n % 19 !== 0) {
            $order->update(['payment_status' => 'paid']);
        }
        if ($n % 3 === 0) {
            $product = $items->first()->product;
            Review::create(['user_id' => $buyer->id, 'order_id' => $order->id, 'product_id' => $product->id, 'rating' => [5, 4, 5, 3, 4, 5, 5][$n % 7], 'comment' => '[Demo] '.[
                'Đóng gói cẩn thận.',
                'Sản phẩm đúng mô tả.',
                'Giao hàng nhanh.',
                'Hướng dẫn dễ hiểu.',
                'Thiết kế đẹp, dễ sử dụng.',
            ][$n % 5], 'is_visible' => $n % 15 !== 0]);
            $product->recalculateRating();
        }
        if ($n % 13 === 0 && $order->payment_status === 'paid') {
            $amount = $n % 2 === 0 ? $order->total : intdiv($order->total, 2);
            $return = ReturnRequest::create(['order_id' => $order->id, 'user_id' => $buyer->id, 'reason' => '[Demo] Khách đổi ý', 'status' => 'approved', 'refund_amount' => $amount, 'refund_method' => 'demo', 'requested_at' => now(), 'processed_at' => now(), 'processed_by_admin_id' => auth()->id()]);
            $this->refunds->record($order, $amount, "DEMO-REF-$n", 'Hoàn tiền mô phỏng', $return, $n % 2 === 0);
        }
    }

    private function transition(Order $order, string $status): void
    {
        $order->statusHistory()->create(['from_status' => $order->status, 'to_status' => $status, 'changed_by_admin_id' => auth()->id(), 'note' => $status === 'cancelled' ? '[Demo] '.($order->payment_method === 'vnpay' ? 'Hết hạn thanh toán' : 'Khách yêu cầu hủy') : '[Demo] Cập nhật đơn mô phỏng']);
        $order->update(['status' => $status, 'processed_by_admin_id' => auth()->id()]);
    }
}
