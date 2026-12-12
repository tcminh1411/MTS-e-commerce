<?php

namespace App\Services;

/**
 * Tính phí vận chuyển theo SPEC.
 *
 * Thứ tự ưu tiên:
 *  1. Freeship >= 5.000.000 (toàn quốc) — override cả bulky.
 *  2. Freeship >= 2.000.000 nếu tỉnh/thành = Cần Thơ — override cả bulky.
 *  3. Ngược lại: fee = base fee (từ shipping_rates.fee) + bulky fee theo tổng weight.
 *
 * Bulky tier (theo tổng weight đơn):
 *  - [0, 3kg)    -> 0
 *  - [3kg, 10kg) -> 30.000
 *  - [10kg, ∞)   -> 60.000
 *
 * Base fee do admin set theo zone + type; service không query DB,
 * nhận base fee qua tham số để dễ test và tách khỏi tầng dữ liệu.
 */
class ShippingFeeService
{
    public const FREESHIP_NATIONWIDE_THRESHOLD = 5_000_000;
    public const FREESHIP_CAN_THO_THRESHOLD = 2_000_000;
    public const FREESHIP_CAN_THO_PROVINCE = 'Cần Thơ';

    private const BULKY_MEDIUM_FROM_GRAM = 3_000;
    private const BULKY_HEAVY_FROM_GRAM = 10_000;
    private const BULKY_MEDIUM_FEE = 30_000;
    private const BULKY_HEAVY_FEE = 60_000;

    /**
     * @return array{
     *   fee: int,
     *   breakdown: array{base: int, bulky: int, freeship: bool}
     * }
     */
    public function calculate(
        string $province,
        int $subtotal,
        int $totalWeightGram,
        int $baseFee,
    ): array {
        $bulkyFee = $this->bulkyFee($totalWeightGram);
        $isFreeship = $this->isFreeship($province, $subtotal);

        if ($isFreeship) {
            return [
                'fee' => 0,
                'breakdown' => ['base' => 0, 'bulky' => 0, 'freeship' => true],
            ];
        }

        return [
            'fee' => $baseFee + $bulkyFee,
            'breakdown' => ['base' => $baseFee, 'bulky' => $bulkyFee, 'freeship' => false],
        ];
    }

    public function isFreeship(string $province, int $subtotal): bool
    {
        if ($subtotal >= self::FREESHIP_NATIONWIDE_THRESHOLD) {
            return true;
        }

        return $subtotal >= self::FREESHIP_CAN_THO_THRESHOLD
            && $province === self::FREESHIP_CAN_THO_PROVINCE;
    }

    public function bulkyFee(int $totalWeightGram): int
    {
        if ($totalWeightGram < self::BULKY_MEDIUM_FROM_GRAM) {
            return 0;
        }

        if ($totalWeightGram < self::BULKY_HEAVY_FROM_GRAM) {
            return self::BULKY_MEDIUM_FEE;
        }

        return self::BULKY_HEAVY_FEE;
    }
}
