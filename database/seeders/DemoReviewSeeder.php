<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Seeder;

class DemoReviewSeeder extends Seeder
{
    public function run(): void
    {
        $orders = Order::query()
            ->where('status', 'completed')
            ->whereNotNull('user_id')
            ->with(['items' => fn ($query) => $query->whereNotNull('product_id')])
            ->orderBy('id')
            ->get();

        $created = 0;
        $ratings = [5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 5, 4, 1];
        $comments = [
            'Sản phẩm chính hãng, đóng gói cẩn thận và giao nhanh.',
            'Chất lượng tốt, đúng mô tả, shop tư vấn nhiệt tình.',
            'Dùng ổn định, pin tốt, rất đáng tiền.',
            'Giao hàng đúng hẹn, sản phẩm nguyên seal.',
            'Thiết kế đẹp, hiệu năng mượt, sẽ ủng hộ tiếp.',
            'Giá tốt, tính năng phù hợp nhu cầu làm việc.',
            'Mua lần hai, chất lượng vẫn rất tốt.',
            'Đóng gói chắc chắn, nhân viên hỗ trợ nhanh.',
            'Hàng đúng mẫu, màu sắc đẹp, không có lỗi.',
            'Sản phẩm hoạt động ổn, hỗ trợ bảo hành rõ ràng.',
            'Tốc độ xử lý nhanh, trải nghiệm hài lòng.',
            'Phụ kiện đầy đủ, kiểm tra trước khi giao.',
            'Chất lượng phù hợp giá tiền.',
            'Còn một vài chỗ hoàn thiện chưa đồng đều.',
            'Sản phẩm nhận được có lỗi, shop đã hỗ trợ nhưng trải nghiệm chưa tốt.',
        ];

        $orderIndex = 0;
        foreach ($orders as $order) {
            $item = $order->items->first();
            if (! $item) {
                continue;
            }

            $reviewIndex = $created;
            if ($reviewIndex >= 15) {
                break;
            }

            $rating = $ratings[$reviewIndex];
            Review::updateOrCreate(
                [
                    'user_id' => $order->user_id,
                    'product_id' => $item->product_id,
                    'order_id' => $order->id,
                ],
                [
                    'rating' => $rating,
                    'comment' => $comments[$reviewIndex],
                    'is_visible' => $rating >= 2,
                ]
            );
            $created++;
            $orderIndex++;
        }

        foreach (Review::where('is_visible', true)->distinct()->pluck('product_id') as $productId) {
            Product::find($productId)?->recalculateRating();
        }
    }
}
