<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class DemoBannerSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            ['home_top', 1, 'Ưu đãi công nghệ mùa cao điểm', 'banners/iPhone - Apple (VN)/hero_iphone_18_pro__faygyzbu2yq2_large.jpg', '/products'],
            ['home_top', 2, 'Galaxy mới - Trả góp 0%', 'banners/Samsung Galaxy Z Fold 8 256GB giá giảm đến 8.5tr, góp 0_/Samsung Galaxy Z Fold8 5G 12GB 256GB - 1.jpg', '/products?q=Samsung'],
            ['home_middle', 1, 'Laptop, PC và linh kiện chính hãng', 'banners/Samsung Việt Nam/Góc nhìn phía sau của bốn thiết bị thuộc dòng Galaxy S26 với các màu khác nhau, chồng lên nhau theo một góc nghiêng sang trái, với một thiết bị Galaxy S26 Ultra màu Tím Cobalt và S Pen.jpg', '/products'],
            ['home_middle', 2, 'Thiết bị Xiaomi chính hãng', 'banners/Xiaomi Việt Nam _ Trang web chính thức của Xiaomi/Video Cover Image Xiaomi 18 Pro Series.jpg', '/products?q=Xiaomi'],
            ['home_bottom', 1, 'Apple Watch & thiết bị đeo thông minh', 'banners/Xiaomi Việt Nam _ Trang web chính thức của Xiaomi/Video Cover Image Xiaomi Watch S5 41mm.jpg', '/products?q=smartwatch'],
            ['home_bottom', 2, 'Phụ kiện công nghệ giảm tới 30%', 'banners/Samsung Galaxy A08 64GB giá rẻ, tặng bộ sạc 790k/Samsung Galaxy A08 4GB 64GB - 1.jpg', '/products'],
        ];

        foreach ($banners as [$position, $sortOrder, $title, $image, $link]) {
            Banner::updateOrCreate(
                ['position' => $position, 'sort_order' => $sortOrder],
                ['title' => $title, 'image' => $image, 'link' => $link, 'is_active' => true]
            );
        }
    }
}
