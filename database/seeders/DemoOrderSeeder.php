<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Models\User;
use App\Services\InventoryService;
use App\Support\Demo\DemoOrderInventory;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Mục đích: tạo 80 đơn hàng demo trong 2 tháng gần nhất.
// Phụ thuộc: DemoProductSeeder, DemoUserSeeder, DemoStockSeeder, ShippingSeeder.
class DemoOrderSeeder extends Seeder
{
    private const STATUS_WEIGHTS = [
        'completed' => 60,
        'shipping' => 10,
        'confirmed' => 10,
        'pending' => 5,
        'cancelled' => 15,
    ];

    private const TOTAL_ORDERS = 80;

    private const DAYS_BACK = 60;

    /**
     * Tạo 150 orders demo trải 60 ngày gần đây.
     * User = các tài khoản customer demo (từ DemoUserSeeder).
     * Idempotent: nếu đã có order của demo user → skip.
     */
    public function run(InventoryService $inventoryService, DemoOrderInventory $demoOrderInventory): void
    {
        $demoUserEmails = array_map(
            static fn (int $number): string => "customer{$number}@gmail.com",
            range(1, 30),
        );
        $demoUserIds = User::whereIn('email', $demoUserEmails)->pluck('id')->all();

        if (empty($demoUserIds)) {
            throw new RuntimeException('Chạy DemoUserSeeder trước DemoOrderSeeder.');
        }

        if (Order::whereIn('user_id', $demoUserIds)->exists()) {
            $this->command->warn('⚠️  Đã có orders demo - bỏ qua (idempotent).');

            return;
        }

        $faker = Factory::create('vi_VN');

        $variants = ProductVariant::with('product:id,name,sku')
            ->where('stock', '>', 0)
            ->get();

        if ($variants->isEmpty()) {
            throw new RuntimeException('DemoOrderSeeder cần biến thể có tồn kho.');
        }

        $rates = ShippingRate::all();
        if ($rates->isEmpty()) {
            throw new RuntimeException('Chạy ShippingSeeder trước DemoOrderSeeder.');
        }

        $statusPool = [];
        foreach (self::STATUS_WEIGHTS as $status => $weight) {
            $statusPool = array_merge($statusPool, array_fill(0, $weight, $status));
        }

        $totalOrders = self::TOTAL_ORDERS;
        $daysBack = self::DAYS_BACK;
        $created = 0;

        DB::transaction(function () use (
            $demoUserIds, $faker, $variants, $rates, $statusPool, $inventoryService, $demoOrderInventory,
            $totalOrders, &$created
        ) {
            for ($i = 0; $i < $totalOrders; $i++) {
                $currentMonth = now()->startOfMonth();
                $previousMonth = $currentMonth->copy()->subMonth();
                $monthStart = $i < 40 ? $previousMonth : $currentMonth;
                $monthEnd = $i < 40
                    ? $previousMonth->copy()->endOfMonth()
                    : now();
                $placedAt = $monthStart->copy()->addDays(
                    random_int(0, max(0, (int) $monthStart->diffInDays($monthEnd)))
                )->setTime(
                    random_int(7, 22),
                    random_int(0, 59),
                    random_int(0, 59)
                );

                $userId = $demoUserIds[array_rand($demoUserIds)];
                $user = User::find($userId);

                $status = $statusPool[array_rand($statusPool)];
                $paymentMethod = (random_int(1, 10) <= 6) ? 'cod' : 'vnpay';

                if (in_array($status, ['completed', 'shipping'], true)) {
                    $paymentStatus = 'paid';
                } elseif ($status === 'cancelled') {
                    $paymentStatus = 'unpaid';
                } elseif ($paymentMethod === 'vnpay' && $status === 'confirmed') {
                    $paymentStatus = 'paid';
                } else {
                    $paymentStatus = 'unpaid';
                }

                $rate = $rates->random();

                // Items: 1-3 variant
                $itemCount = random_int(1, 3);
                $picked = $variants->random(min($itemCount, $variants->count()));
                if (! $picked instanceof Collection) {
                    $picked = collect([$picked]);
                }

                $subtotal = 0;
                $itemsData = [];
                foreach ($picked as $variant) {
                    $qty = random_int(1, 2);
                    $unitPrice = (int) $variant->final_price;
                    if ($unitPrice <= 0) {
                        $unitPrice = 100000;
                    }
                    $lineTotal = $unitPrice * $qty;
                    $subtotal += $lineTotal;

                    $itemsData[] = [
                        'product' => $variant->product,
                        'variant' => $variant,
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'line_total' => $lineTotal,
                    ];
                }

                // 10 đơn dùng mã giảm giá, phân bố đều trong 80 đơn.
                $discount = 0;
                $couponCode = null;
                if ($i % 8 === 0 && $subtotal >= 100000) {
                    $couponCodes = ['SALE10', 'SALE20', 'TECH50K', 'WELCOME50K'];
                    $couponCode = $couponCodes[((int) ($i / 8)) % count($couponCodes)];
                    $discount = $couponCode === 'SALE10'
                        ? (int) min($subtotal * 0.1, 100000)
                        : ($couponCode === 'SALE20'
                            ? (int) min($subtotal * 0.2, 200000)
                            : 50000);
                }

                $shippingFee = (int) $rate->fee;
                $total = $subtotal - $discount + $shippingFee;

                $orderNumber = 'ORD-'.$placedAt->format('Ymd')
                    .'-'.str_pad((string) (1000 + $i + 1), 4, '0', STR_PAD_LEFT);

                $order = Order::create([
                    'order_number' => $orderNumber,
                    'user_id' => $userId,
                    'guest_email' => null,
                    'status' => $status,
                    'payment_status' => $paymentStatus,
                    'payment_method' => $paymentMethod,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                    'shipping_fee' => $shippingFee,
                    'total' => $total,
                    'coupon_code' => $couponCode,
                    'shipping_zone_id' => $rate->zone_id,
                    'shipping_rate_id' => $rate->id,
                    'shipping_rate_name' => $rate->name,
                    'recipient_name' => $user->full_name ?? $faker->name(),
                    'recipient_phone' => '0'.random_int(900000000, 999999999),
                    'recipient_email' => $user->email,
                    'shipping_address' => $faker->address(),
                    'note' => null,
                    'placed_at' => $placedAt,
                ]);

                // Ghi đè timestamps order theo placed_at
                DB::table('orders')->where('id', $order->id)->update([
                    'created_at' => $placedAt,
                    'updated_at' => $placedAt,
                ]);

                // OrderItems
                foreach ($itemsData as $row) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $row['product']?->id,
                        'variant_id' => $row['variant']->id,
                        'product_name' => $row['product']?->name ?? '(N/A)',
                        'variant_name' => $row['variant']->getAttribute('name'),
                        'sku' => $row['product']?->sku,
                        'unit_price' => $row['unit_price'],
                        'quantity' => $row['qty'],
                        'line_total' => $row['line_total'],
                    ]);
                }

                $demoOrderInventory->deduct($order, $inventoryService);
                $this->recordHistory($order, $status, $placedAt);
                $created++;
            }
        });

        $this->command->info("✅ DemoOrderSeeder: tạo {$created} orders.");
    }

    /**
     * Ghi timeline trạng thái. Mỗi bước cách nhau vài giờ để trông tự nhiên.
     */
    private function recordHistory(Order $order, string $finalStatus, Carbon $placedAt): void
    {
        $steps = match ($finalStatus) {
            'confirmed' => ['pending', 'confirmed'],
            'shipping' => ['pending', 'confirmed', 'shipping'],
            'completed' => ['pending', 'confirmed', 'shipping', 'completed'],
            'cancelled' => ['pending', 'cancelled'],
            default => ['pending'],
        };

        $from = null;
        $stepTime = $placedAt->copy();

        foreach ($steps as $idx => $to) {
            $history = OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $idx === 0 ? 'Đơn hàng được tạo.' : null,
                'changed_by_user_id' => null,
            ]);

            DB::table('order_status_history')->where('id', $history->id)->update([
                'created_at' => $stepTime,
                'updated_at' => $stepTime,
            ]);

            $from = $to;
            $stepTime = $stepTime->copy()->addHours(random_int(4, 48));
        }
    }
}
