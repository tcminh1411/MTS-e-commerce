<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoProductSeeder extends Seeder
{
    public function run(): void
    {
        $catMap = Category::pluck('id', 'slug');
        $brandMap = Brand::pluck('id', 'slug');

        $products = [
            ['iPhone 18 Pro 256GB', 'iphone-18-pro-256gb', 'smartphone', 'apple', 38990000, 37990000, 'iPhone 18 Pro', 'Đen', ['Đen 256GB', 'Xám Titan 256GB', 'Xanh Dương 256GB']],
            ['iPhone 18 Pro Max 256GB', 'iphone-18-pro-max-256gb', 'smartphone', 'apple', 41990000, 38990000, 'iPhone 18 Pro', 'Xám Titan', ['Xám Titan 256GB', 'Xám Titan 512GB', 'Đen 512GB']],
            ['iPhone Air 256GB', 'iphone-air-256gb', 'smartphone', 'apple', 28990000, 27990000, 'iPhone Air', 'Xanh Dương', ['Xanh Dương 256GB', 'Trắng 256GB', 'Đen 256GB']],
            ['iPhone Duo 256GB', 'iphone-duo-256gb', 'smartphone', 'apple', 64990000, 62990000, 'iPhone Duo', 'Xám Titan', ['Xám Titan 256GB', 'Đen 256GB']],
            ['iPhone 17 128GB', 'iphone-17-128gb', 'smartphone', 'apple', 24990000, 23990000, 'iPhone 17', 'Xanh Dương', ['Xanh Dương 128GB', 'Đen 128GB', 'Trắng 128GB']],
            ['Samsung Galaxy S26 Ultra 12GB 256GB', 'samsung-galaxy-s26-ultra-256gb', 'smartphone', 'samsung', 31490000, 30990000, 'Samsung Galaxy S26 Ultra', 'Tím Cobalt', ['Tím Cobalt 256GB', 'Đen Classic 256GB', 'Xanh Sky Blue 256GB', 'Trắng Classic 256GB']],
            ['Samsung Galaxy S26 Ultra 12GB 512GB', 'samsung-galaxy-s26-ultra-512gb', 'smartphone', 'samsung', 35490000, 34990000, 'Samsung Galaxy S26 Ultra', 'Xanh Sky Blue', ['Xanh Sky Blue 512GB', 'Bạc 512GB', 'Đen Classic 512GB']],
            ['Samsung Galaxy A37 5G 8GB 128GB', 'samsung-galaxy-a37-5g-128gb', 'smartphone', 'samsung', 8990000, 8490000, 'Samsung Galaxy A37', 'Xanh Dương', ['Xanh Dương 128GB', 'Đen 128GB']],
            ['Samsung Galaxy A08 4GB 64GB', 'samsung-galaxy-a08-64gb', 'smartphone', 'samsung', 3490000, 3290000, 'Samsung Galaxy A08', 'Đen', ['Đen 64GB', 'Bạc 64GB']],
            ['Xiaomi 15 Ultra 5G 16GB 1TB', 'xiaomi-15-ultra-1tb', 'smartphone', 'xiaomi', 32990000, 29990000, 'Xiaomi 15 Ultra', 'Đen', ['Đen 1TB', 'Trắng 1TB']],
            ['POCO X8 Pro Max 12GB 512GB', 'poco-x8-pro-max-512gb', 'smartphone', 'xiaomi', 12990000, 11990000, 'POCO X8 Pro Max', 'Đen', ['Đen 512GB', 'Xanh Dương 512GB']],
            ['Redmi Note 14 Pro Plus 5G 8GB 256GB', 'redmi-note-14-pro-plus-256gb', 'smartphone', 'xiaomi', 8990000, 7990000, 'Redmi Note 14 Pro Plus', 'Tím', ['Tím 256GB', 'Đen 256GB', 'Trắng 256GB']],
            ['OPPO Find X8 16GB 512GB', 'oppo-find-x8-512gb', 'smartphone', 'oppo', 24990000, 22990000, 'OPPO Find X8', 'Xanh Dương', ['Xanh Dương 512GB', 'Đen 512GB']],
            ['OPPO Reno15 5G 12GB 256GB', 'oppo-reno15-256gb', 'smartphone', 'oppo', 13990000, 12990000, 'OPPO Reno15', 'Xanh Dương', ['Xanh Dương 256GB', 'Trắng 256GB']],
            ['Huawei Mate X7 16GB 512GB', 'huawei-mate-x7-512gb', 'smartphone', 'huawei', 36990000, 34990000, 'Huawei Mate X7', 'Đen', ['Đen 512GB', 'Xám Titan 512GB']],
            ['Nokia 3210 4G', 'nokia-3210-4g', 'dien-thoai-pho-thong', 'nokia', 1490000, null, 'Nokia 3210', 'Xanh Dương', ['Đen 64GB', 'Xanh Dương 64GB']],

            ['Xiaomi Pad 8 Pro 8GB 128GB', 'xiaomi-pad-8-pro-128gb', 'ipad', 'xiaomi', 11990000, 10990000, 'Xiaomi Pad 8 Pro', 'Xám Titan', ['Chỉ Wi-Fi 128GB', 'Chỉ Wi-Fi 256GB']],
            ['iPad A16 Wi-Fi 128GB 2025', 'ipad-a16-128gb', 'ipad', 'apple', 10990000, 9990000, 'iPad A16', 'Xanh Dương', ['Chỉ Wi-Fi 128GB', 'Chỉ Wi-Fi 256GB']],
            ['Xiaomi Redmi Pad 2 Pro 5G 6GB 128GB', 'xiaomi-redmi-pad-2-pro-5g', 'android-tablet', 'xiaomi', 7990000, 7490000, 'Xiaomi Redmi Pad 2 Pro', 'Xám Titan', ['Wi-Fi + 5G 128GB', 'Wi-Fi + 5G 256GB']],
            ['Lenovo Yoga Tab 12GB 256GB', 'lenovo-yoga-tab-256gb', 'android-tablet', 'lenovo', 12990000, 11990000, 'Lenovo Yoga Tab', 'Xám Titan', ['Chỉ Wi-Fi 256GB', 'Wi-Fi + 5G 256GB']],

            ['MacBook Air M5 13 inch 16GB 512GB', 'macbook-air-m5-512gb', 'macbook', 'apple', 34890000, 34890000, 'MacBook Air M5', 'Xám Titan', ['M3 Pro 16GB/512GB']],
            ['MacBook Neo 13 inch 8GB 256GB', 'macbook-neo-256gb', 'macbook', 'apple', 18690000, 18690000, 'MacBook Neo', 'Bạc', ['M3 Pro 8GB/256GB']],
            ['Laptop ASUS Vivobook 16 X1607CA', 'asus-vivobook-16-x1607ca', 'laptop-van-phong', 'asus', 18490000, 16990000, 'ASUS Vivobook 16', 'Đen', ['i5 / 16GB / 512GB', 'i7 / 16GB / 1TB']],
            ['Laptop Acer Aspire Lite 14', 'acer-aspire-lite-14', 'laptop-van-phong', 'acer', 11990000, 10990000, 'Acer Aspire Lite', 'Bạc', ['i5 / 8GB / 512GB', 'i7 / 16GB / 1TB']],
            ['Laptop Lenovo IdeaPad Slim 3 14IWC11', 'lenovo-ideapad-slim-3', 'laptop-van-phong', 'lenovo', 12990000, 11990000, 'Lenovo IdeaPad Slim 3', 'Xám Titan', ['i5 / 16GB / 512GB', 'i7 / 16GB / 1TB']],
            ['Laptop Dell 14 DC14250', 'dell-14-dc14250', 'laptop-van-phong', 'dell', 27990000, 26990000, 'Dell 14', 'Bạc', ['i5 / 16GB / 512GB', 'i7 / 32GB / 1TB']],
            ['Laptop ASUS Zenbook 14 UX3405CA', 'asus-zenbook-14-ux3405ca', 'laptop-mong-nhe', 'asus', 32490000, 30990000, 'ASUS Zenbook 14', 'Xám Titan', ['i5 / 16GB / 512GB', 'i7 / 32GB / 1TB']],
            ['Laptop ASUS ROG Strix G16 i7 RTX 4060', 'asus-rog-strix-g16', 'laptop-gaming', 'asus', 34990000, 32990000, 'ASUS ROG Strix G16', 'Đen', ['i7 / 16GB / 512GB', 'i7 / 32GB / 1TB']],
            ['Laptop MSI Katana 15 i7 RTX 4060', 'msi-katana-15', 'laptop-gaming', 'msi', 27990000, 25990000, 'MSI Katana 15', 'Đen', ['i7 / 16GB / 512GB', 'i7 / 32GB / 1TB']],

            ['PC CPS văn phòng Intel i3 Gen 12', 'pc-cps-office-i3-gen12', 'pc-van-phong', 'dell', 10990000, 9990000, 'PC văn phòng i3', 'Đen', ['i5 / 8GB / 256GB']],
            ['PC CPS văn phòng Intel i5 Gen 12', 'pc-cps-office-i5-gen12', 'pc-van-phong', 'hp', 14990000, 13990000, 'PC văn phòng i5', 'Đen', ['i5 / 16GB / 512GB']],
            ['Mini PC văn phòng R3 3200G', 'mini-pc-r3-3200g', 'mini-pc', 'acer', 6990000, 6490000, 'Mini PC R3', 'Đen', ['Ryzen 5 / 8GB / 256GB']],

            ['Màn hình Gaming ASUS VY249HG3 24 inch', 'man-hinh-asus-vy249hg3', 'man-hinh-gaming', 'asus', 2490000, 2290000, 'ASUS VY249HG3', 'Đen', ['Đen']],
            ['Màn hình Xiaomi A27QI 2026 27 inch', 'man-hinh-xiaomi-a27qi', 'man-hinh-van-phong', 'xiaomi', 2990000, 2790000, 'Xiaomi A27QI', 'Xám Titan', ['Xám Titan']],
            ['VGA ASUS Dual GeForce RTX 3060 OC 12GB', 'vga-asus-rtx3060', 'vga', 'asus', 7990000, 7490000, 'ASUS RTX 3060', 'Đen', ['Đen']],
            ['RAM Laptop Kingston 16GB 3200MHz', 'ram-laptop-kingston-16gb', 'ram', 'kingston', 1090000, 990000, 'RAM Kingston 16GB', 'Đen', ['16GB']],
            ['Ổ cứng di động SSD Kingston XS1000 1TB', 'ssd-kingston-xs1000-1tb', 'o-cung-di-dong', 'kingston', 2490000, 2290000, 'Kingston XS1000', 'Đen', ['1TB']],
            ['Case máy tính MSI MAG FORGE 120A', 'case-msi-mag-forge-120a', 'case', 'msi', 1490000, 1390000, 'MSI MAG FORGE', 'Đen', ['Đen']],

            ['Apple Watch Series 12 42mm', 'apple-watch-series-12-42mm', 'smartwatch', 'apple', 9490000, 9490000, 'Apple Watch Series 12', 'Đen', ['42mm Đen', '46mm Trắng']],
            ['Apple Watch Ultra 49mm', 'apple-watch-ultra-49mm', 'smartwatch', 'apple', 14990000, 14990000, 'Apple Watch Ultra', 'Xanh Dương', ['49mm Xanh Dương', '49mm Trắng']],
            ['Amazfit Active 3 Premium', 'amazfit-active-3-premium', 'smartwatch', 'amazfit', 2990000, 2790000, 'Amazfit Active 3', 'Đen', ['44mm Đen', '44mm Xám Titan']],

            ['Tai nghe OPPO Enco Clip2', 'oppo-enco-clip2', 'tws', 'oppo', 2290000, 2090000, 'OPPO Enco Clip2', 'Trắng', ['Trắng', 'Đen']],
            ['Tai nghe Gaming ASUS ROG Delta II', 'asus-rog-delta-ii', 'tai-nghe-gaming', 'asus', 5990000, 5490000, 'ROG Delta II', 'Đen', ['Đen']],
            ['Loa Karaoke xách tay Acnos CPS-30S', 'acnos-cps-30s', 'loa-karaoke-xach-tay', 'acnos', 8990000, 8490000, 'Acnos CPS-30S', 'Đen', ['Đen']],
            ['Microphone thu âm Podcast Boya K3', 'boya-k3-podcast', 'micro-thu-am-podcast', 'boya', 2990000, 2790000, 'Boya K3', 'Đen', ['Đen']],
            ['Combo Bàn phím - Chuột - Tai nghe Havit KB501CM', 'havit-kb501cm', 'chuot-ban-phim', 'havit', 1690000, 1690000, 'Havit KB501CM', 'Đen', ['Đen']],
            ['Sạc Samsung 60W EP-T6010N', 'samsung-ep-t6010n-60w', 'sac-cap', 'samsung', 990000, 890000, 'Samsung 60W', 'Trắng', ['Trắng', 'Đen']],
            ['Máy chơi game Sony PS5 Slim', 'sony-playstation-5-slim', 'gaming-gear', 'sony', 14990000, 13990000, 'PlayStation 5 Slim', 'Trắng', ['Đen', 'Trắng']],
            ['Camera IP ngoài trời TP-Link Tapo TC40', 'tp-link-tapo-tc40', 'smart-home', 'tp-link', 790000, 790000, 'TP-Link Tapo TC40', 'Trắng', ['Trắng']],
        ];

        foreach ($products as $index => $item) {
            [$name, $slug, $categorySlug, $brandSlug, $price, $salePrice, $imageKeyword, $defaultColor, $variantNames] = $item;
            if (! isset($catMap[$categorySlug], $brandMap[$brandSlug])) {
                throw new \RuntimeException("Thiếu danh mục hoặc thương hiệu cho {$slug}");
            }

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'sku' => 'SP-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'category_id' => $catMap[$categorySlug],
                    'brand_id' => $brandMap[$brandSlug],
                    'product_type' => count($variantNames) > 1 ? 'variable' : 'simple',
                    'short_description' => $name.' chính hãng, bảo hành theo hãng, dữ liệu tham khảo từ CellphoneS.',
                    'description' => '<p>'.$name.' là sản phẩm công nghệ chính hãng. Thông tin cấu hình, dung lượng và màu sắc được cập nhật theo đúng biến thể bán tại cửa hàng.</p>',
                    'price' => $price,
                    'sale_price' => $salePrice,
                    'cost_price' => (int) round($price * 0.82),
                    'currency' => 'VND',
                    'weight_gram' => 300,
                    'status' => 'active',
                    'is_featured' => $index < 16,
                    'published_at' => now()->subDays(($index % 45)),
                    'rating_avg' => 0,
                    'rating_count' => 0,
                    'sold_count' => 20 + (($index * 17) % 180),
                    'meta_title' => $name,
                    'meta_description' => $name.' chính hãng giá tốt',
                ]
            );

            $product->images()->delete();
            $imageUrls = $this->getProductImages($imageKeyword, $brandSlug, $categorySlug);
            foreach ($imageUrls as $imageIndex => $url) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'url' => $url,
                    'alt' => $name,
                    'sort_order' => $imageIndex,
                    'is_primary' => $imageIndex === 0,
                ]);
            }

            $product->variants()->delete();
            foreach ($variantNames as $variantIndex => $variantName) {
                $variantPrice = $price;
                if (str_contains($variantName, '512GB') && str_contains($name, 'iPhone 18 Pro')) {
                    $variantPrice = $price + 6000000;
                }
                ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => 'SP-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT).'-'.str_pad((string) ($variantIndex + 1), 2, '0', STR_PAD_LEFT),
                    'name' => $variantName,
                    'price' => $variantPrice,
                    'sale_price' => $salePrice,
                    'cost_price' => (int) round($variantPrice * 0.82),
                    'weight_gram' => 300,
                    'is_default' => $variantIndex === 0,
                    'stock' => 0,
                    'status' => 'active',
                    'sort_order' => $variantIndex,
                ]);
            }
        }

        $this->attachAttributesToVariants();

        $this->command->info('DemoProductSeeder: đã seed '.count($products).' sản phẩm thật từ CellphoneS.');
    }

    private function getProductImages(string $keyword, string $brand, string $category): array
    {
        $root = storage_path('app/public/products');
        $files = [];
        if (! is_dir($root)) {
            return [];
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && preg_match('/\.(jpg|jpeg|png|webp)$/i', $file->getFilename())) {
                $relative = 'products/'.str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
                $files[] = $relative;
            }
        }

        $normalize = fn (string $value): string => Str::lower(str_replace(['-', '_'], ' ', $value));
        $keyword = $normalize($keyword);
        $matched = array_values(array_filter($files, function (string $file) use ($keyword, $normalize): bool {
            $parts = preg_split('/\s+/', $keyword);
            $haystack = $normalize($file);
            $score = 0;
            foreach ($parts as $part) {
                if (mb_strlen($part) >= 3 && str_contains($haystack, $normalize($part))) {
                    $score++;
                }
            }

            return $score >= min(2, count($parts));
        }));

        if ($matched === []) {
            $brand = $normalize($brand);
            $matched = array_values(array_filter($files, fn (string $file): bool => str_contains($normalize($file), $brand)));
        }

        if ($matched === []) {
            $matched = array_values(array_filter($files, fn (string $file): bool => str_contains($normalize($file), $normalize($category))));
        }

        sort($matched);

        return array_slice(array_values(array_unique($matched)), 0, 3);
    }

    private function attachAttributesToVariants(): void
    {
        $attributes = Attribute::query()->with('values')->get()->keyBy('slug');
        $products = Product::with(['category', 'variants'])->get();

        foreach ($products as $product) {
            $slug = $product->category?->slug;
            $attrSlugs = match (true) {
                in_array($slug, ['smartphone', 'dien-thoai-gaming', 'dien-thoai-pho-thong'], true) => ['mau-sac', 'dung-luong', 'ram'],
                in_array($slug, ['ipad', 'android-tablet'], true) => ['mau-sac', 'dung-luong', 'phien-ban-ket-noi'],
                in_array($slug, ['laptop-gaming', 'laptop-van-phong', 'laptop-mong-nhe', 'macbook'], true) => ['cpu', 'ram', 'dung-luong'],
                $slug === 'smartwatch' => ['mau-sac', 'kich-thuoc-mat'],
                in_array($slug, ['chuot-ban-phim', 'gaming-gear'], true) => ['loai-switch-layout', 'mau-sac'],
                default => ['tinh-trang-may-xuat-xu', 'mau-sac'],
            };

            $product->productAttributes()->delete();
            $sort = 0;
            foreach ($attrSlugs as $attrSlug) {
                $attribute = $attributes->get($attrSlug);
                if (! $attribute) {
                    continue;
                }
                $product->productAttributes()->create([
                    'attribute_id' => $attribute->id,
                    'is_variation' => true,
                    'sort_order' => $sort++,
                ]);
            }

            foreach ($product->variants as $variant) {
                $valueIds = [];
                foreach ($attrSlugs as $attrSlug) {
                    $attribute = $attributes->get($attrSlug);
                    if (! $attribute) {
                        continue;
                    }
                    $value = $this->findAttributeValue($attribute, $variant->name);
                    if ($value) {
                        $valueIds[] = $value->id;
                    }
                }
                $variant->attributeValues()->sync(array_values(array_unique($valueIds)));
            }
        }
    }

    private function findAttributeValue(Attribute $attribute, string $variantName): ?AttributeValue
    {
        $name = Str::lower($variantName);
        foreach ($attribute->values as $value) {
            $needle = Str::lower($value->value);
            if ($needle !== '' && str_contains($name, $needle)) {
                return $value;
            }
        }

        return null;
    }
}
