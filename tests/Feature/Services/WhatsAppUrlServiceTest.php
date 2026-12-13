<?php

namespace Tests\Feature\Services;

use App\Models\Product;
use App\Models\Setting;
use App\Services\OfferService;
use App\Services\ProductPricingService;
use App\Services\WhatsAppUrlService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class WhatsAppUrlServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_regular_price_link_contains_arabic_text_and_a_url_encoded_product_url(): void
    {
        $this->configureWhatsAppNumber('+966 (50) 123-4567');
        $product = $this->pricedProduct('1299.50');
        $productUrl = 'https://shop.example/products/laptop-rtl';

        $url = app(WhatsAppUrlService::class)->forProduct($product, $productUrl);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('https', parse_url($url, PHP_URL_SCHEME));
        $this->assertSame('wa.me', parse_url($url, PHP_URL_HOST));
        $this->assertSame('/966501234567', parse_url($url, PHP_URL_PATH));
        $this->assertStringContainsString('1299.50 USD', $query['text']);
        $this->assertStringContainsString($productUrl, $query['text']);
        $this->assertStringContainsString('المنتج: '.$product->name, $query['text']);
        $this->assertStringNotContainsString('سعر العرض:', $query['text']);
    }

    public function test_active_offer_price_and_utc_expiration_are_included_in_the_message(): void
    {
        $now = CarbonImmutable::parse('2026-11-24 12:00:00 UTC');
        CarbonImmutable::setTestNow($now);
        $this->configureWhatsAppNumber('00966501234567');
        $product = $this->pricedProduct('100.00');
        $offer = app(OfferService::class)->create($product, '75.00');

        $url = app(WhatsAppUrlService::class)->forProduct($product, 'https://shop.example/products/phone');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('/966501234567', parse_url($url, PHP_URL_PATH));
        $this->assertStringContainsString('السعر المعروض: 75.00 USD', $query['text']);
        $this->assertStringContainsString('سعر العرض: 75.00 USD', $query['text']);
        $this->assertStringContainsString(
            $offer->expires_at->utc()->format('Y-m-d H:i:s').' UTC',
            $query['text'],
        );
    }

    public function test_missing_or_invalid_whatsapp_number_is_rejected(): void
    {
        $product = $this->pricedProduct('50.00');

        try {
            app(WhatsAppUrlService::class)->forProduct($product, 'https://shop.example/products/item');
            $this->fail('A missing business WhatsApp number should be rejected.');
        } catch (DomainException) {
            $this->assertDatabaseCount('settings', 0);
        }

        $this->configureWhatsAppNumber('call us');

        $this->expectException(InvalidArgumentException::class);
        app(WhatsAppUrlService::class)->forProduct($product, 'https://shop.example/products/item');
    }

    public function test_product_url_must_use_http_or_https(): void
    {
        $this->configureWhatsAppNumber('966501234567');
        $product = $this->pricedProduct('50.00');

        $this->expectException(InvalidArgumentException::class);
        app(WhatsAppUrlService::class)->forProduct($product, 'javascript:alert(1)');
    }

    private function configureWhatsAppNumber(string $phoneNumber): void
    {
        Setting::query()->create([
            'setting_key' => 'whatsapp_number',
            'value' => $phoneNumber,
            'group_name' => 'contact',
        ]);
    }

    private function pricedProduct(string $price): Product
    {
        $product = Product::factory()->create();
        app(ProductPricingService::class)->setInitialPrice($product, $price);

        return $product;
    }
}
