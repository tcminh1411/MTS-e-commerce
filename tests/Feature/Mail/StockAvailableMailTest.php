<?php

namespace Tests\Feature\Mail;

use App\Mail\StockAvailableMail;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAvailableMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_renders_brand_product_link_variant_stock_sku_and_sale_price(): void
    {
        $product = Product::create([
            'name' => 'Phone',
            'slug' => 'phone',
            'price' => 100000,
            'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'PHONE-BLUE',
            'name' => 'Blue',
            'price' => 100000,
            'sale_price' => 90000,
            'is_default' => false,
            'stock' => 3,
            'status' => 'active',
        ]);
        $mail = new StockAvailableMail($variant);

        $mail->assertSeeInHtml('Minh Thái Shop');
        $mail->assertSeeInHtml('Phone');
        $mail->assertSeeInHtml('Blue');
        $mail->assertSeeInHtml('3');
        $mail->assertSeeInHtml('PHONE-BLUE');
        $text = html_entity_decode(strip_tags($mail->render()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertMatchesRegularExpression('/(?<![0-9.])90\.000[\s\p{Z}]+₫/u', $text);
        $mail->assertSeeInHtml(url('/products/phone'));
    }
}
