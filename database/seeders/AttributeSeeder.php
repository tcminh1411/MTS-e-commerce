<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Dung lượng' => [
                'type' => 'select',
                'values' => [['64GB', null], ['128GB', null], ['256GB', null], ['512GB', null], ['1TB', null], ['2TB', null]],
            ],
            'CPU' => [
                'type' => 'select',
                'values' => [['i5', null], ['i7', null], ['i9', null], ['Ryzen 5', null], ['Ryzen 7', null], ['Ryzen 9', null], ['M3 Pro', null], ['M3 Max', null]],
            ],
            'RAM' => [
                'type' => 'select',
                'values' => [['8GB', null], ['16GB', null], ['18GB', null], ['32GB', null], ['36GB', null], ['64GB', null]],
            ],
            'Màu sắc' => [
                'type' => 'color',
                'values' => [
                    ['Đen', '#111827'], ['Trắng', '#F9FAFB'], ['Xám Titan', '#A8A29E'],
                    ['Bạc', '#D1D5DB'], ['Xanh Dương', '#2563EB'], ['Hồng', '#EC4899'],
                    ['Đỏ', '#DC2626'], ['Xanh Lá', '#16A34A'], ['Tím', '#7C3AED'],
                    ['Xanh', '#2563EB'], ['Titan Tự Nhiên', '#A8A29E'],
                    ['Titan Xanh', '#3B4A5E'], ['Titan Đen', '#1F2937'],
                    ['Titan Tím', '#7C3AED'],
                ],
            ],
            'Dung lượng lưu trữ' => [
                'type' => 'select',
                'values' => [
                    ['64GB', null], ['128GB', null], ['256GB', null],
                    ['512GB', null], ['1TB', null], ['2TB', null],
                ],
            ],
            'Dung lượng bộ nhớ RAM' => [
                'type' => 'select',
                'values' => [
                    ['8GB', null], ['16GB', null], ['32GB', null], ['64GB', null],
                ],
            ],
            'Phiên bản kết nối' => [
                'type' => 'select',
                'values' => [['Chỉ Wi-Fi', null], ['Wi-Fi + 5G', null]],
            ],
            'Kích thước mặt' => [
                'type' => 'select',
                'values' => [['40mm', null], ['41mm', null], ['44mm', null], ['45mm', null], ['49mm', null]],
            ],
            'Loại switch - layout' => [
                'type' => 'select',
                'values' => [['Red Switch', null], ['Blue Switch', null], ['Brown Switch', null], ['Tenkeyless', null]],
            ],
            'Tình trạng máy - xuất xứ' => [
                'type' => 'select',
                'values' => [['Chính hãng VN/A', null], ['Nhập khẩu', null], ['Hàng trưng bày', null], ['Máy cũ 99%', null]],
            ],
        ];

        foreach ($data as $name => $meta) {
            $attribute = Attribute::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'type' => $meta['type'], 'sort_order' => 0]
            );

            foreach ($meta['values'] as $index => [$value, $color]) {
                AttributeValue::updateOrCreate(
                    ['attribute_id' => $attribute->id, 'slug' => Str::slug($value)],
                    ['value' => $value, 'color_code' => $color, 'sort_order' => $index]
                );
            }
        }
    }
}
