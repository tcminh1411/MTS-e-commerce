<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ShippingRate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

final readonly class CheckoutQuote
{
    private function __construct(
        public ?array $buyNow,
        public string $intentKey,
        public ?string $cartHash,
        private array $lines,
        private array $rates,
        private int $subtotal,
        private int $weight,
        private ?array $coupon = null,
    ) {}

    public static function capture(Collection $items, Collection $zones, int $subtotal, int $weight, ?array $buyNow, ?string $buyNowKey = null): self
    {
        $rates = [];
        foreach ($zones as $zone) {
            foreach ($zone->rates as $rate) {
                $rates[$rate->id] = [(int) $zone->id, (int) $rate->fee];
            }
        }

        [$cartHash, $intentKey] = $buyNow
            ? [null, $buyNowKey ?? bin2hex(random_bytes(32))]
            : CheckoutSubmission::cartKeys($items);

        return new self($buyNow, $intentKey, $cartHash, self::lines($items), $rates, $subtotal, $weight);
    }

    private static function lines(Collection $items): array
    {
        return $items->map(fn (CartItem $item) => [
            (int) $item->product_id, (int) $item->variant_id, (int) $item->quantity,
            (string) $item->unit_price, $item->product->name, $item->variant->name, $item->variant->sku,
        ])->sort()->values()->all();
    }

    // Each rendered form and coupon response gets its own immutable snapshot.
    public function store(?Coupon $coupon = null, int $discount = 0): string
    {
        $id = (string) Str::uuid();
        Cache::put(self::key($id), [
            'buyNow' => $this->buyNow,
            'intentKey' => $this->intentKey,
            'cartHash' => $this->cartHash,
            'lines' => $this->lines,
            'rates' => $this->rates,
            'subtotal' => $this->subtotal,
            'weight' => $this->weight,
            'coupon' => self::discountDetails($coupon, $discount),
        ], now()->addMinutes(30));

        return $id;
    }

    public static function find(mixed $id): ?self
    {
        if (! is_string($id) || ! Str::isUuid($id)) {
            return null;
        }

        $data = Cache::get(self::key($id));

        return isset($data['intentKey']) ? new self(...$data) : null;
    }

    public static function forget(string $id): void
    {
        Cache::forget(self::key($id));
    }

    private static function discountDetails(?Coupon $coupon, int $discount): ?array
    {
        return $coupon ? [$coupon->id, $coupon->code, $discount] : null;
    }

    private static function key(string $id): string
    {
        return 'checkout:'.session()->getId().':'.auth()->id().':'.$id;
    }

    public function assertCurrent(
        Collection $items,
        ShippingRate $rate,
        string $province,
        int $fee,
        ?Coupon $coupon,
        int $discount,
        int $total,
        ShippingFeeService $shipping,
    ): void {
        if ($this->lines !== self::lines($items)) {
            throw new RuntimeException('Sản phẩm, phân loại, số lượng hoặc giá bán đã thay đổi.');
        }

        $quoted = $this->rates[$rate->id] ?? null;
        if (! $quoted || $quoted[0] !== (int) $rate->zone_id) {
            throw new RuntimeException('Phương thức vận chuyển đã thay đổi.');
        }

        $expectedFee = $shipping->calculate($province, $this->subtotal, $this->weight, $quoted[1])['fee'];
        if ($expectedFee !== $fee) {
            throw new RuntimeException('Phí vận chuyển đã thay đổi.');
        }

        if ($this->coupon !== self::discountDetails($coupon, $discount)) {
            throw new RuntimeException('Mã giảm giá hoặc số tiền giảm đã thay đổi.');
        }

        if ($this->subtotal + $expectedFee - ($this->coupon[2] ?? 0) !== $total) {
            throw new RuntimeException('Tổng tiền đơn hàng đã thay đổi.');
        }
    }
}
