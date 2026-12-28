<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class CheckoutSubmission
{
    public function __construct(private OrderService $orders) {}

    // Tabs showing the same cart share one intent until payment closes or expires.
    public static function cartKeys(Collection $items): array
    {
        $rows = $items->map(fn (CartItem $item) => [
            $item->cart_id, $item->id, $item->variant_id, $item->quantity,
        ])->sort()->values()->all();
        $cartHash = hash('sha256', json_encode([auth()->id() ?? session()->getId(), $rows], JSON_THROW_ON_ERROR));
        $last = DB::table('checkout_submissions')->where('cart_hash', $cartHash)
            ->orderByDesc('order_id')->first();

        if ($last) {
            $order = Order::findOrFail($last->order_id);
            if ($order->status === 'pending' && $order->payment_status === 'unpaid'
                && $order->payments()->where('expires_at', '>', now())->exists()) {
                return [$cartHash, $last->intent_key];
            }
        }

        return [$cartHash, hash('sha256', $cartHash.':'.$last?->order_id)];
    }

    /** @return array{Order, bool} Order and whether the submitted details conflict with an earlier checkout. */
    public function submit(mixed $id, ?CheckoutQuote $quote, array $data): array
    {
        if (! is_string($id) || ! Str::isUuid($id)) {
            throw new RuntimeException('Báo giá không hợp lệ hoặc đã hết hạn.');
        }

        $key = hash('sha256', session()->getId().':'.auth()->id().':'.$id);
        $data['shipping_rate_id'] = (int) $data['shipping_rate_id'];
        $data['coupon_code'] = strtoupper($data['coupon_code'] ?? '');
        ksort($data);
        $fingerprint = hash('sha256', json_encode(array_filter($data, fn ($value) => $value !== null), JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($quote, $key, $fingerprint, $data) {
            $claims = DB::table('checkout_submissions');
            if ($quote) {
                // A concurrent insert waits for the winning transaction to commit or roll back.
                $claims->insertOrIgnore([
                    'intent_key' => $quote->intentKey,
                    'quote_key' => $key,
                    'request_hash' => $fingerprint,
                    'cart_hash' => $quote->cartHash,
                    'created_at' => now(),
                ]);
                $claims->where('intent_key', $quote->intentKey);
            } else {
                // A lost response can be replayed after the quote has left the cache.
                $claims->where('quote_key', $key);
            }

            // The inserter owns the exclusive lock. Replays only read the committed result.
            $claim = $claims->sharedLock()->first();
            if (! $claim) {
                throw new RuntimeException('Báo giá không hợp lệ hoặc đã hết hạn.');
            }

            if ($claim->order_id !== null) {
                $order = Order::where('user_id', auth()->id())->findOrFail($claim->order_id);

                return [$order, $claim->request_hash !== $fingerprint || $claim->quote_key !== $key];
            }

            $order = $this->orders->placeOrder($data, $quote->buyNow, $quote);
            $claims->update(['order_id' => $order->id]);

            return [$order, false];
        }, 3);
    }
}
