<?php

namespace Tests\Unit;

use App\Support\Shipping\ProvinceRegistry;
use PHPUnit\Framework\TestCase;

class ProvinceRegistryTest extends TestCase
{
    public function test_lists_34_provinces_each_mapped_to_a_region(): void
    {
        $this->assertCount(34, ProvinceRegistry::all());
        $this->assertSame('MN', ProvinceRegistry::regionCodeFor('Cần Thơ'));
        $this->assertSame('MB', ProvinceRegistry::regionCodeFor('Hà Nội'));
        $this->assertSame('MT', ProvinceRegistry::regionCodeFor('Đà Nẵng'));
    }

    public function test_infers_province_from_legacy_address_text(): void
    {
        $this->assertSame('TP. Hồ Chí Minh', ProvinceRegistry::infer('12 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh'));
        $this->assertSame('TP. Hồ Chí Minh', ProvinceRegistry::infer('Số 5, Sài Gòn'));
        $this->assertNull(ProvinceRegistry::infer('Khu phố 1, Thị xã Dĩ An, Bình Dương'));
    }
}
