<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesCompletedPurchase
{
    private function purchaseFor(User $buyer, Product $product): Order
    {
        $order = Order::create([
            'order_number' => 'ORD-'.Str::upper(Str::random(10)),
            'user_id' => $buyer->id, 'status' => 'completed', 'payment_status' => 'paid',
            'payment_method' => 'cod', 'subtotal' => 100000, 'total' => 100000,
            'shipping_fee' => 0, 'discount_amount' => 0, 'shipping_rate_name' => 'Standard',
            'recipient_name' => 'Customer', 'recipient_phone' => '0900000000',
            'shipping_address' => 'Test address', 'placed_at' => now(),
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name,
            'unit_price' => 100000, 'quantity' => 1, 'line_total' => 100000,
        ]);

        return $order;
    }
}
