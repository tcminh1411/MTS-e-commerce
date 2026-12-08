<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Điện thoại & Máy tính bảng' => [
                'image_url' => 'categories/jN8Vb4BOCnbBk0lLKMEh0AuUDU6EvXqqpBM3eI5V.jpg',
                'children' => [
                    'Điện thoại di động' => ['dien-thoai', 'Điện thoại phổ thông', 'Smartphone 5G', 'Điện thoại gập', 'Điện thoại Gaming'],
                    'Máy tính bảng' => ['tablet', 'iPad', 'Máy tính bảng Android', 'Máy đọc sách'],
                ],
            ],
            'Laptop & Máy tính' => [
                'children' => [
                    'Laptop theo nhu cầu' => ['laptop', 'Laptop Văn phòng', 'Laptop Gaming', 'Laptop Đồ họa - Kỹ thuật', 'Laptop Mỏng nhẹ', 'MacBook'],
                    'PC - Máy tính bộ' => ['pc-may-tinh-bo', 'PC Gaming', 'PC Văn phòng', 'PC Đồ họa', 'Mini PC', 'Máy tính đồng bộ'],
                    'Màn hình máy tính' => ['man-hinh-may-tinh', 'Màn hình Gaming', 'Màn hình Đồ họa', 'Màn hình Văn phòng', 'Màn hình Cong', 'Màn hình Di động'],
                ],
            ],
            'Linh kiện máy tính' => [
                'children' => [
                    'Linh kiện cốt lõi' => ['linh-kien-cot-loi', 'CPU', 'Mainboard', 'RAM', 'VGA'],
                    'Lưu trữ & Nguồn' => ['luu-tru-n-guon', 'Ổ cứng SSD', 'Ổ cứng HDD', 'PSU'],
                    'Tản nhiệt & Vỏ máy' => ['tan-nhiet-vo-may', 'Case', 'Tản nhiệt khí', 'Tản nhiệt nước AIO', 'Quạt tản nhiệt'],
                ],
            ],
            'Thiết bị âm thanh' => [
                'children' => [
                    'Tai nghe' => ['tai-nghe', 'Tai nghe True Wireless', 'Tai nghe Bluetooth chụp tai', 'Tai nghe có dây', 'Tai nghe Gaming'],
                    'Loa' => ['loa', 'Loa Bluetooth di động', 'Loa vi tính', 'Loa Soundbar', 'Loa Karaoke xách tay'],
                    'Micro' => ['micro', 'Micro thu âm - Podcast', 'Micro cài áo không dây'],
                ],
            ],
            'Phụ kiện công nghệ' => [
                'children' => [
                    'Phụ kiện di động' => ['phu-kien-di-dong', 'Sạc dự phòng', 'Củ sạc - Cáp sạc', 'Ốp lưng - Bao da', 'Kính cường lực', 'Giá đỡ điện thoại'],
                    'Phụ kiện Laptop & PC' => ['phu-kien-laptop-pc', 'Chuột máy tính', 'Bàn phím cơ', 'Lót chuột', 'Balo - Túi chống sốc', 'Giá đỡ Laptop', 'Hub USB-C'],
                    'Thiết bị lưu trữ & Mạng' => ['thiet-bi-luu-tru-mang', 'Thẻ nhớ', 'USB', 'Ổ cứng di động', 'Router Wi-Fi', 'Bộ kích sóng Wi-Fi', 'Thiết bị mạng Mesh'],
                ],
            ],
            'Thiết bị đeo thông minh & Nhà thông minh' => [
                'children' => [
                    'Thiết bị đeo' => ['wearables', 'Smartwatch', 'Vòng đeo tay thông minh', 'Đồng hồ định vị trẻ em'],
                    'Nhà thông minh' => ['smart-home', 'Camera an ninh', 'Robot hút bụi', 'Máy lọc không khí', 'Ổ cắm - Công tắc thông minh', 'Khóa cửa thông minh'],
                ],
            ],
            'Thiết bị văn phòng & Gaming Gear' => [
                'children' => [
                    'Thiết bị văn phòng' => ['thiet-bi-van-phong', 'Máy in', 'Mực in', 'Máy chiếu', 'Webcam', 'Thiết bị hội nghị'],
                    'Góc làm việc & Gaming' => ['gaming-gear', 'Ghế Gaming', 'Ghế Công thái học', 'Bàn nâng hạ', 'Controller', 'Máy chơi game Console'],
                ],
            ],
        ];

        $parentOrder = 10;
        foreach ($tree as $parentName => $parentNode) {
            $parentSlug = Str::slug($parentName);
            $parent = Category::updateOrCreate(
                ['slug' => $parentSlug],
                [
                    'name' => $parentName,
                    'image_url' => $parentNode['image_url'] ?? null,
                    'sort_order' => $parentOrder,
                    'is_active' => true,
                    'description' => 'Danh mục '.$parentName,
                ]
            );

            $parentOrder += 10;
            $childOrder = 10;
            foreach ($parentNode['children'] as $childName => $leafNames) {
                $childSlug = Str::slug($childName);
                $child = Category::updateOrCreate(
                    ['slug' => $childSlug],
                    [
                        'parent_id' => $parent->id,
                        'name' => $childName,
                        'sort_order' => $childOrder,
                        'is_active' => true,
                        'description' => 'Danh mục '.$childName,
                    ]
                );
                $childOrder += 10;

                $leafOrder = 10;
                $compatibilitySlug = $leafNames[0] ?? null;
                foreach (array_slice($leafNames, 1) as $leafName) {
                    $leafSlug = Str::slug($leafName);
                    if ($leafName === 'Laptop Văn phòng') {
                        $leafSlug = 'laptop-van-phong';
                    } elseif ($leafName === 'Laptop Gaming') {
                        $leafSlug = 'laptop-gaming';
                    } elseif ($leafName === 'MacBook') {
                        $leafSlug = 'macbook';
                    } elseif ($leafName === 'iPad') {
                        $leafSlug = 'ipad';
                    } elseif ($leafName === 'Máy tính bảng Android') {
                        $leafSlug = 'android-tablet';
                    } elseif ($leafName === 'Smartwatch') {
                        $leafSlug = 'smartwatch';
                    } elseif ($leafName === 'Tai nghe True Wireless') {
                        $leafSlug = 'tws';
                    } elseif ($leafName === 'Loa Bluetooth di động') {
                        $leafSlug = 'loa-bluetooth';
                    } elseif ($leafName === 'Chuột máy tính') {
                        $leafSlug = 'chuot-ban-phim';
                    } elseif ($leafName === 'Củ sạc - Cáp sạc') {
                        $leafSlug = 'sac-cap';
                    } elseif ($leafName === 'Ốp lưng - Bao da') {
                        $leafSlug = 'op-lung-bao-da';
                    } elseif ($leafName === 'Điện thoại phổ thông') {
                        $leafSlug = 'dien-thoai-pho-thong';
                    } elseif ($leafName === 'Điện thoại Gaming') {
                        $leafSlug = 'dien-thoai-gaming';
                    } elseif ($leafName === 'Smartphone 5G') {
                        $leafSlug = 'smartphone';
                    }

                    Category::updateOrCreate(
                        ['slug' => $leafSlug],
                        [
                            'parent_id' => $child->id,
                            'name' => $leafName,
                            'sort_order' => $leafOrder,
                            'is_active' => true,
                            'description' => 'Danh mục '.$leafName,
                        ]
                    );
                    $leafOrder += 10;
                }

                if ($compatibilitySlug) {
                    Category::updateOrCreate(
                        ['slug' => $compatibilitySlug],
                        [
                            'parent_id' => $child->id,
                            'name' => $childName,
                            'sort_order' => 0,
                            'is_active' => true,
                            'description' => 'Danh mục '.$childName,
                        ]
                    );
                }
            }
        }

        $brandFiles = [
            'Apple' => 'Điện thoại Apple.jpg',
            'Samsung' => 'Điện thoại Samsung.jpg',
            'Xiaomi' => 'Điện thoại Xiaomi.jpg',
            'OPPO' => 'Điện thoại OPPO.jpg',
            'Huawei' => 'Điện thoại Huawei.jpg',
            'HONOR' => 'HONOR.jpg',
            'Lenovo' => 'Lenovo.jpg',
            'ASUS' => 'Asus.jpg',
            'Dell' => 'Dell.jpg',
            'HP' => 'HP.jpg',
            'Acer' => 'Acer.jpg',
            'MSI' => 'MSI.jpg',
            'Logitech' => 'Logitech.jpg',
            'Razer' => 'Razer_Logo,_symbol,_meaning,_history,_PNG,_brand_logos-world (1).jpg',
            'Kingston' => 'SanDisk.jpg',
            'SanDisk' => 'SanDisk.jpg',
            'JBL' => 'JBL.jpg',
            'Sony' => 'Sony.jpg',
            'Anker' => 'Anker.jpg',
            'Baseus' => 'Baseus.jpg',
            'Realme' => 'Điện thoại realme.jpg',
            'Vivo' => 'Điện thoại vivo.jpg',
            'Havit' => 'Havit.jpg',
        ];

        foreach ($brandFiles as $name => $file) {
            Brand::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'logo_url' => 'brands/'.$file,
                    'description' => 'Thương hiệu '.$name,
                    'is_active' => true,
                ]
            );
        }

        Brand::updateOrCreate(
            ['slug' => 'amazfit'],
            [
                'name' => 'Amazfit',
                'logo_url' => 'products/Đồng hồ thông minh _ Smartwatch giá rẻ, Góp 0_, Có thu cũ/Đồng hồ thông minh Amazfit Active 3 Premium.jpg',
                'description' => 'Thương hiệu Amazfit',
                'is_active' => true,
            ]
        );

        foreach ([
            'Nokia',
            'TP-Link',
            'Acnos',
            'Boya',
        ] as $brandName) {
            Brand::updateOrCreate(
                ['slug' => Str::slug($brandName)],
                [
                    'name' => $brandName,
                    'logo_url' => null,
                    'description' => 'Thương hiệu '.$brandName,
                    'is_active' => true,
                ]
            );
        }
    }
}
