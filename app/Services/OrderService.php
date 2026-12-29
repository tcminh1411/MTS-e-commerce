<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OrderService
{
    public function __construct(
        private CartService $cartService,
        private StockReservationService $reservations,
        private CouponService $couponService,
        private ShippingFeeService $shippingFeeService,
    ) {}

    /**
     * Tạo đơn hàng từ cart hiện tại hoặc một sản phẩm mua ngay trong session.
     *
     * @param array{
     *   recipient_name: string,
     *   recipient_phone: string,
     *   recipient_email?: ?string,
     *   shipping_address: string,
     *   province: string,
     *   shipping_rate_id: int,
     *   payment_method: string,
     *   note?: ?string,
     * } $data
     */
    public function placeOrder(array $data, ?array $buyNowItem = null, ?CheckoutQuote $quote = null): Order
    {
        return DB::transaction(function () use ($data, $buyNowItem, $quote) {
            if ($buyNowItem === null) {
                $cart = $this->cartService->current();

                // Lock items để tránh race condition khi 2 request cùng checkout
                $items = $cart->items()->lockForUpdate()->get();

                if ($items->isEmpty()) {
                    throw new RuntimeException('Giỏ hàng đang trống, không thể đặt hàng.');
                }

            } else {
                $item = CartItem::fromBuyNow($buyNowItem);
                if (! $item) {
                    throw new RuntimeException('Thông tin mua ngay không hợp lệ. Vui lòng chọn lại sản phẩm.');
                }

                $cart = new Cart;
                $items = collect([$item]);
            }

            $warehouses = $this->reservations->lockWarehouses();
            $this->validateAndPriceItems($items);

            // Tính subtotal + tổng weight TRƯỚC để validate rate khả dụng
            $subtotal = (int) $items->sum(fn ($i) => $i->unit_price * $i->quantity);
            $totalWeightGram = (int) $items->sum(function ($i) {
                $w = $i->variant?->weight_gram ?? $i->product?->weight_gram ?? 0;

                return $i->quantity * $w;
            });

            // Khu vực giao hàng suy ra từ tỉnh/thành; rate phải thuộc đúng khu vực đó
            $zone = ShippingZone::forProvince((string) ($data['province'] ?? ''));
            if (! $zone) {
                throw new RuntimeException('Không xác định được khu vực giao hàng cho tỉnh/thành đã chọn.');
            }

            // Fetch rate + validate khả dụng cho subtotal & weight (defensive — tránh user submit rate_id cũ)
            $rate = ShippingRate::forSubtotal($subtotal)
                ->forWeight($totalWeightGram)
                ->where('zone_id', $zone->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->find($data['shipping_rate_id']);

            if (! $rate) {
                throw new RuntimeException('Phương thức vận chuyển không khả dụng cho đơn hàng này. Vui lòng chọn lại.');
            }

            $shippingCalculation = $this->shippingFeeService->calculate(
                (string) ($data['province'] ?? ''),
                $subtotal,
                $totalWeightGram,
                (int) $rate->fee,
            );
            $shippingFee = $shippingCalculation['fee'];

            // Áp dụng coupon (nếu user nhập mã)
            $discount = 0;
            $couponCode = null;
            $couponModel = null;

            if (! empty($data['coupon_code'])) {
                // Gán items đã lock vào cart để CouponService dùng luôn, tránh query lại
                $cart->setRelation('items', $items);
                $cart->loadMissing('items.product');

                $couponResult = $this->couponService->apply(
                    $data['coupon_code'],
                    $cart,
                    Auth::user(),
                );

                if (! $couponResult['ok']) {
                    throw new RuntimeException($couponResult['message']);
                }

                $discount = $couponResult['discount'];
                $couponCode = $couponResult['coupon']->code;
                $couponModel = $couponResult['coupon'];
            }

            $total = $subtotal - $discount + $shippingFee;

            $quote?->assertCurrent(
                $items, $rate, $data['province'], $shippingFee,
                $couponModel, $discount, $total, $this->shippingFeeService,
            );

            // Tạo Order (snapshot địa chỉ + phí ship + tên rate)
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => Auth::id(),                          // null nếu guest
                'guest_email' => Auth::check() ? null : ($data['recipient_email'] ?? null),
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'payment_method' => $data['payment_method'],
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'coupon_code' => $couponCode,
                'shipping_zone_id' => $rate->zone_id,
                'shipping_rate_id' => $rate->id,
                'shipping_rate_name' => $rate->name,
                'recipient_name' => $data['recipient_name'],
                'recipient_phone' => $data['recipient_phone'],
                'recipient_email' => $data['recipient_email'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'note' => $data['note'] ?? null,
                'placed_at' => now(),
            ]);

            // Tạo OrderItems (snapshot)
            foreach ($items as $item) {
                $product = $item->product;
                $variant = $item->variant;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product?->id,
                    'variant_id' => $variant?->id,
                    'product_name' => $product?->name ?? '(sản phẩm đã xoá)',
                    // getAttribute() an toàn nếu ProductVariant không có cột 'name'
                    'variant_name' => $variant?->getAttribute('name'),
                    'sku' => $variant->sku,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'line_total' => $item->unit_price * $item->quantity,
                ]);
            }
            $this->reservations->reserve($order, $items, $warehouses);

            // Ghi history lần đầu
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => 'Đơn hàng được tạo.',
                'changed_by_user_id' => Auth::id(),
            ]);

            // Ghi nhận lượt dùng coupon (tăng used_count + insert coupon_usages)
            if ($couponModel) {
                $this->couponService->recordUsage($couponModel, $order, Auth::user());
            }

            if ($order->payment_method === 'vnpay') {
                $order->payments()->create([
                    'reference' => (string) Str::ulid(),
                    'amount' => $order->total,
                    'expires_at' => $order->placed_at->copy()->addMinutes(15),
                    'cart_snapshot' => $buyNowItem === null
                        ? $items->map(fn ($item) => $item->only(['id', 'cart_id', 'variant_id', 'quantity']))->values()->all()
                        : null,
                ]);
            } elseif ($order->payment_method === 'cod' && $buyNowItem === null) {
                $cart->items()->whereKey($items->modelKeys())->delete();
            }

            return $order;
        });
    }

    public function snapshotCostAtShipping(Order $order): void
    {
        $order->loadMissing('items.variant');

        foreach ($order->items as $item) {
            if ($item->unit_cost !== null) {
                continue; // đã chốt rồi, không ghi đè
            }

            $item->unit_cost = (int) ($item->variant?->cost_price ?? 0);
            $item->save();
        }
    }

    /** @param Collection<int, CartItem> $items */
    private function validateAndPriceItems(Collection $items): void
    {
        $products = Product::whereIn('id', $items->pluck('product_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $variants = ProductVariant::whereIn('id', $items->pluck('variant_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($items as $item) {
            $item->setRelation('product', $products->get($item->product_id));
            $item->setRelation('variant', $variants->get($item->variant_id));

            if ($error = $item->checkoutError()) {
                throw new RuntimeException($error);
            }

            $item->unit_price = $item->variant->final_price;
        }
    }

    /** Sinh mã đơn tăng tuần tự theo ngày, khóa sequence trong transaction checkout. */
    private function generateOrderNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = 'ORD-'.$date.'-';

        DB::table('order_number_sequences')->insertOrIgnore([
            'sequence_date' => $date,
            'last_number' => 0,
        ]);

        $sequence = DB::table('order_number_sequences')
            ->where('sequence_date', $date)
            ->lockForUpdate()
            ->first();

        $lastNumber = (int) $sequence->last_number;
        $latestOrderNumber = Order::query()
            ->where('order_number', 'like', $prefix.'%')
            ->orderByDesc('order_number')
            ->value('order_number');

        if ($latestOrderNumber) {
            $lastNumber = max($lastNumber, (int) substr($latestOrderNumber, strlen($prefix)));
        }

        $nextNumber = $lastNumber + 1;
        DB::table('order_number_sequences')
            ->where('sequence_date', $date)
            ->update(['last_number' => $nextNumber]);

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
