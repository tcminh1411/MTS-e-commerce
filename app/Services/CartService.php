<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartService
{
    public function current(): Cart
    {
        if (Auth::check()) {
            return Cart::firstOrCreate(
                ['user_id' => Auth::id()],
                ['currency' => 'VND']
            );
        }

        $token = session('guest_cart_token');
        if (! $token) {
            $token = (string) Str::uuid();
            session(['guest_cart_token' => $token]);
        }

        return Cart::firstOrCreate(
            ['session_token' => $token],
            ['currency' => 'VND', 'expires_at' => now()->addDays(30)]
        );
    }

    public function hasInsufficientStock(Cart $cart): bool
    {
        $cart->loadMissing('items.product', 'items.variant');

        return $cart->items->contains(fn (CartItem $item): bool => $item->checkoutError() !== null);
    }

    public function add(Product $product, ?ProductVariant $variant, int $qty = 1): CartItem
    {
        $cart = $this->current();
        $price = $variant?->final_price ?? $product->final_price;

        return DB::transaction(function () use ($cart, $product, $variant, $qty, $price) {
            $existing = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->where('variant_id', $variant?->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->quantity += $qty;
                $existing->unit_price = $price;
                $existing->save();

                return $existing;
            }

            return CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'quantity' => $qty,
                'unit_price' => $price,
            ]);
        });
    }

    public function updateQty(CartItem $item, int $qty): void
    {
        if ($qty <= 0) {
            $item->delete();

            return;
        }
        $item->quantity = $qty;
        $item->save();
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(): void
    {
        $this->current()->items()->delete();
    }

    public function mergeGuestIntoUser(int $userId): void
    {
        $guestToken = session('guest_cart_token');
        if (! $guestToken) {
            return;
        }

        DB::transaction(function () use ($guestToken, $userId) {
            $guestCart = Cart::where('session_token', $guestToken)->whereNull('user_id')->lockForUpdate()->first();
            if (! $guestCart) {
                return;
            }
            $userCart = Cart::firstOrCreate(
                ['user_id' => $userId],
                ['currency' => 'VND']
            );

            foreach ($guestCart->items()->orderBy('variant_id')->lockForUpdate()->get() as $gItem) {
                $existing = CartItem::where('cart_id', $userCart->id)
                    ->where('product_id', $gItem->product_id)
                    ->where('variant_id', $gItem->variant_id)
                    ->lockForUpdate()->first();

                if ($existing) {
                    $existing->quantity += $gItem->quantity;
                    $existing->unit_price = $gItem->unit_price;
                    $existing->save();
                } else {
                    $gItem->cart_id = $userCart->id;
                    $gItem->save();
                }
            }

            $guestCart->items()->delete();
            $guestCart->delete();
            DB::afterCommit(function () use ($guestToken) {
                if (session('guest_cart_token') === $guestToken) {
                    session()->forget('guest_cart_token');
                }
            });
        }, 3);
    }

    public function refreshPrices(Cart $cart): void
    {
        $cart->loadMissing('items.product', 'items.variant');
        foreach ($cart->items as $item) {
            $newPrice = $item->variant?->final_price ?? $item->product?->final_price;
            if ($newPrice !== null && (float) $item->unit_price !== (float) $newPrice) {
                $item->unit_price = $newPrice;
                $item->save();
            }
        }
    }
}
