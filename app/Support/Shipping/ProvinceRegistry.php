<?php

namespace App\Support\Shipping;

use Illuminate\Support\Str;

/**
 * Danh sách 34 tỉnh/thành sau sáp nhập (hiệu lực từ 12/6/2025) và ánh xạ sang khu vực giao hàng.
 */
final class ProvinceRegistry
{
    /**
     * @var array<string, array<int, string>> Khu vực giao hàng (mã zone) => danh sách tỉnh/thành.
     */
    public const REGIONS = [
        'MB' => [
            'Hà Nội', 'Hải Phòng', 'Quảng Ninh', 'Bắc Ninh', 'Hưng Yên', 'Ninh Bình', 'Phú Thọ',
            'Thái Nguyên', 'Tuyên Quang', 'Lào Cai', 'Lạng Sơn', 'Cao Bằng', 'Điện Biên', 'Lai Châu', 'Sơn La',
        ],
        'MT' => [
            'Huế', 'Đà Nẵng', 'Thanh Hóa', 'Nghệ An', 'Hà Tĩnh', 'Quảng Trị', 'Quảng Ngãi',
            'Gia Lai', 'Đắk Lắk', 'Khánh Hòa', 'Lâm Đồng',
        ],
        'MN' => [
            'TP. Hồ Chí Minh', 'Đồng Nai', 'Tây Ninh', 'Cần Thơ', 'Vĩnh Long', 'Đồng Tháp', 'An Giang', 'Cà Mau',
        ],
    ];

    /**
     * @var array<string, array<int, string>> Tên gọi khác dùng để nhận diện địa chỉ cũ.
     */
    private const ALIASES = [
        'TP. Hồ Chí Minh' => ['Hồ Chí Minh', 'TP HCM', 'TPHCM', 'Sài Gòn', 'Saigon'],
        'Huế' => ['Thừa Thiên Huế'],
    ];

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_merge(...array_values(self::REGIONS));
    }

    public static function isValid(?string $province): bool
    {
        return $province !== null && in_array($province, self::all(), true);
    }

    public static function regionCodeFor(string $province): ?string
    {
        foreach (self::REGIONS as $regionCode => $provinces) {
            if (in_array($province, $provinces, true)) {
                return $regionCode;
            }
        }

        return null;
    }

    /**
     * Suy luận tỉnh/thành từ chuỗi địa chỉ tự do. Lấy tên xuất hiện ở cuối chuỗi (thường là tỉnh/thành).
     */
    public static function infer(?string $text): ?string
    {
        $normalizedText = self::normalize((string) $text);
        if ($normalizedText === '') {
            return null;
        }

        $matchedProvince = null;
        $matchedPosition = -1;

        foreach (self::all() as $province) {
            foreach (array_merge([$province], self::ALIASES[$province] ?? []) as $candidate) {
                $position = self::lastPosition($normalizedText, self::normalize($candidate));

                if ($position !== null && $position > $matchedPosition) {
                    $matchedProvince = $province;
                    $matchedPosition = $position;
                }
            }
        }

        return $matchedProvince;
    }

    private static function normalize(string $text): string
    {
        $ascii = Str::lower(Str::ascii($text));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $ascii));
    }

    private static function lastPosition(string $haystack, string $needle): ?int
    {
        if ($needle === '') {
            return null;
        }

        $pattern = '/(?<![a-z0-9])'.preg_quote($needle, '/').'(?![a-z0-9])/';

        if (preg_match_all($pattern, $haystack, $matches, PREG_OFFSET_CAPTURE) === 0) {
            return null;
        }

        return end($matches[0])[1];
    }
}
