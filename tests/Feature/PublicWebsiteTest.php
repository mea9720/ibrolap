<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductPrice;
use App\Models\ProductView;
use App\Models\Setting;
use App\Services\PublicCatalogService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_public_home_and_catalog_only_show_published_products_with_active_taxonomy(): void
    {
        $visible = $this->publishedProduct('Visible Laptop', '1200.00');
        $draft = $this->publishedProduct('Hidden Draft', '500.00', ['is_published' => false]);
        $inactiveBrandProduct = $this->publishedProduct('Inactive Brand Phone', '700.00', ['inactive_brand' => true]);

        $this->get('/')->assertOk()->assertSee('Visible Laptop')->assertDontSee('Hidden Draft')->assertDontSee('Inactive Brand Phone');
        $this->get('/products?search=Visible&min_price=1000&max_price=1300&sort=price_asc')
            ->assertOk()->assertSee('Visible Laptop')->assertDontSee('Hidden Draft');
        $this->get('/products?search=Hidden')->assertOk()->assertDontSee($draft->name);
        $this->get('/products?search=Visible&min_price=1400&max_price=1300')->assertSessionHasErrors('max_price');

        $this->assertDatabaseHas('products', ['id' => $inactiveBrandProduct->id, 'is_published' => true]);
    }

    public function test_product_page_shows_specs_and_records_a_privacy_safe_view_once_per_day(): void
    {
        $product = $this->publishedProduct('Spec Laptop', '999.00');
        $attribute = Attribute::factory()->create(['name' => 'Memory', 'unit' => 'GB']);
        ProductAttributeValue::factory()->create(['product_id' => $product->id, 'attribute_id' => $attribute->id, 'value' => '16']);

        $this->get(route('products.show', $product->slug))->assertOk()->assertSee('Spec Laptop')->assertSee('Memory')->assertSee('16 GB')->assertSee('application/ld+json')->assertSee('schema.org');
        $this->assertDatabaseCount('product_views', 1);
        $this->assertSame(64, strlen(ProductView::query()->firstOrFail()->session_hash));
    }

    public function test_offer_listing_uses_utc_window_and_shows_discount_countdown_and_whatsapp(): void
    {
        $now = CarbonImmutable::parse('2026-11-24 12:00:00 UTC');
        CarbonImmutable::setTestNow($now);
        $product = $this->publishedProduct('Offer Phone', '100.00');
        Offer::factory()->create([
            'product_id' => $product->id,
            'regular_price_snapshot' => '100.00',
            'offer_price' => '75.00',
            'starts_at' => $now->subHour(),
            'expires_at' => $now->addHours(2),
            'status' => 'active',
        ]);
        $expired = $this->publishedProduct('Expired Offer Phone', '200.00');
        Offer::factory()->create([
            'product_id' => $expired->id,
            'starts_at' => $now->subHours(4),
            'expires_at' => $now->subMinute(),
            'status' => 'active',
        ]);
        Setting::query()->create(['setting_key' => 'whatsapp_number', 'value' => '966501234567', 'group_name' => 'general']);

        $response = $this->get('/offers')->assertOk()->assertSee('Offer Phone')->assertDontSee('Expired Offer Phone')
            ->assertSee('25.00 USD')->assertSee('offerCountdown(')->assertSee('wa.me/966501234567');
        $this->assertStringContainsString('سعر العرض: 75.00 USD', rawurldecode($response->getContent()));
    }

    public function test_comparison_keeps_at_most_four_published_products_in_session(): void
    {
        $products = collect(range(1, 5))->map(fn (int $number) => $this->publishedProduct('Compare Product '.$number, (string) (100 * $number).'.00'));

        foreach ($products->take(4) as $product) {
            $this->from('/products')->post('/compare/add', ['product_id' => $product->id])->assertRedirect('/products');
        }
        $this->from('/products')->post('/compare/add', ['product_id' => $products[4]->id])->assertSessionHasErrors('comparison');

        $response = $this->get('/compare')->assertOk()->assertSee('Compare Product 1')->assertSee('Compare Product 4')->assertDontSee('Compare Product 5');
        $this->assertStringContainsString('400.00 USD', $response->getContent());
    }

    public function test_public_settings_cache_is_invalidated_when_a_setting_changes(): void
    {
        $catalog = app(PublicCatalogService::class);
        $this->assertArrayNotHasKey('business_name', $catalog->settings());

        Setting::query()->create(['setting_key' => 'business_name', 'value' => 'Ibro Lap', 'group_name' => 'general']);

        $this->assertSame('Ibro Lap', $catalog->settings()['business_name']);
    }

    public function test_homepage_product_id_cache_is_invalidated_after_catalog_changes(): void
    {
        $catalog = app(PublicCatalogService::class);
        $relations = ['category', 'brand', 'primaryImage', 'productPrice'];
        $selectFeatured = fn () => $catalog->publishedProductsQuery()->where('is_featured', true)->limit(8);
        $this->assertCount(0, $catalog->homeProducts('cache-test', $selectFeatured, $relations));

        $product = $this->publishedProduct('New Featured Device', '500.00');
        $product->forceFill(['is_featured' => true])->save();

        $this->assertSame($product->id, $catalog->homeProducts('cache-test', $selectFeatured, $relations)->first()->id);
    }

    public function test_sitemap_robots_and_security_headers_are_available(): void
    {
        $product = $this->publishedProduct('Sitemap Laptop', '1400.00');

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee(route('products.show', $product->slug));
        $product->forceFill(['slug' => 'sitemap-laptop-updated'])->save();
        $updatedSitemap = $this->get('/sitemap.xml')->assertSee(route('products.show', 'sitemap-laptop-updated'));
        $this->assertStringNotContainsString('<loc>'.route('products.show', 'sitemap-laptop').'</loc>', $updatedSitemap->getContent());
        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('/sitemap.xml');
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_estimated_turkish_lira_price_displays_only_when_exchange_rate_is_configured(): void
    {
        $now = CarbonImmutable::parse('2026-11-24 12:00:00 UTC');
        CarbonImmutable::setTestNow($now);

        $regular = $this->publishedProduct('Regular TRY Laptop', '100.00');
        $discounted = $this->publishedProduct('Offer TRY Phone', '100.00');
        Offer::factory()->create([
            'product_id' => $discounted->id,
            'regular_price_snapshot' => '100.00',
            'offer_price' => '75.00',
            'starts_at' => $now->subHour(),
            'expires_at' => $now->addHours(4),
            'status' => 'active',
        ]);

        $this->post('/compare/add', ['product_id' => $regular->id])->assertRedirect();
        $this->post('/compare/add', ['product_id' => $discounted->id])->assertRedirect();

        $this->get('/')->assertOk()->assertDontSee('ل.ت');
        $this->get('/products')->assertOk()->assertDontSee('ل.ت');
        $this->get(route('products.show', $regular->slug))->assertOk()->assertDontSee('ل.ت');
        $this->get('/offers')->assertOk()->assertDontSee('ل.ت');
        $this->get('/compare')->assertOk()->assertDontSee('ل.ت');

        Setting::query()->create(['setting_key' => 'usd_to_try_rate', 'value' => '35.25', 'group_name' => 'general']);

        $this->get('/')->assertOk()->assertSee('3,525.00 ل.ت')->assertSee('2,643.75 ل.ت');
        $this->get('/products')->assertOk()->assertSee('3,525.00 ل.ت')->assertSee('2,643.75 ل.ت');
        $this->get(route('products.show', $regular->slug))->assertOk()->assertSee('3,525.00 ل.ت');
        $this->get(route('products.show', $discounted->slug))->assertOk()->assertSee('2,643.75 ل.ت');
        $this->get('/offers')->assertOk()->assertSee('2,643.75 ل.ت');
        $this->get('/compare')->assertOk()->assertSee('3,525.00 ل.ت')->assertSee('2,643.75 ل.ت');
    }

    public function test_products_page_filters_by_filterable_technical_specifications_and_ignores_non_filterable(): void
    {
        $laptopA = $this->publishedProduct('ProBook i7', '1350.00');
        $laptopB = $this->publishedProduct('IdeaPad i5', '850.00');

        $processor = Attribute::factory()->create([
            'name' => 'المعالج',
            'name_tr' => 'İşlemci',
            'slug' => 'processor',
            'input_type' => 'text',
            'is_filterable' => true,
            'sort_order' => 1,
        ]);
        $memory = Attribute::factory()->create([
            'name' => 'الذاكرة',
            'name_tr' => 'Bellek (RAM)',
            'slug' => 'memory',
            'input_type' => 'number',
            'unit' => 'GB',
            'is_filterable' => true,
            'sort_order' => 2,
        ]);
        $battery = Attribute::factory()->create([
            'name' => 'البطارية',
            'slug' => 'battery',
            'input_type' => 'number',
            'unit' => 'mAh',
            'is_filterable' => false,
            'sort_order' => 3,
        ]);

        $processor->categories()->sync([$laptopA->category_id, $laptopB->category_id]);
        $memory->categories()->sync([$laptopA->category_id, $laptopB->category_id]);
        $battery->categories()->sync([$laptopA->category_id, $laptopB->category_id]);

        ProductAttributeValue::factory()->create(['product_id' => $laptopA->id, 'attribute_id' => $processor->id, 'value' => 'Core i7']);
        ProductAttributeValue::factory()->create(['product_id' => $laptopA->id, 'attribute_id' => $memory->id, 'value' => '16']);
        ProductAttributeValue::factory()->create(['product_id' => $laptopA->id, 'attribute_id' => $battery->id, 'value' => '5000']);

        ProductAttributeValue::factory()->create(['product_id' => $laptopB->id, 'attribute_id' => $processor->id, 'value' => 'Core i5']);
        ProductAttributeValue::factory()->create(['product_id' => $laptopB->id, 'attribute_id' => $memory->id, 'value' => '8']);
        ProductAttributeValue::factory()->create(['product_id' => $laptopB->id, 'attribute_id' => $battery->id, 'value' => '4000']);

        $this->get('/products')
            ->assertOk()
            ->assertSee('المعالج')
            ->assertSee('الذاكرة')
            ->assertSee('Core i7')
            ->assertSee('16 GB')
            ->assertDontSee('البطارية');

        $this->get('/products?'.http_build_query(['specs' => [$processor->id => 'Core i7']]))
            ->assertOk()
            ->assertSee('ProBook i7')
            ->assertDontSee('IdeaPad i5');

        $this->get('/products?'.http_build_query(['specs' => [$processor->id => 'Core i7', $memory->id => '8']]))
            ->assertOk()
            ->assertDontSee('ProBook i7')
            ->assertDontSee('IdeaPad i5');

        $this->get('/products?'.http_build_query(['specs' => [$battery->id => '4000']]))
            ->assertOk()
            ->assertSee('ProBook i7')
            ->assertSee('IdeaPad i5');

        $this->withHeaders(['Accept-Language' => 'tr-TR,tr;q=0.9'])
            ->get('/products')
            ->assertOk()
            ->assertSee('İşlemci')
            ->assertSee('Bellek (RAM)');
    }

    /** @param array<string, mixed> $overrides */
    private function publishedProduct(string $name, string $price, array $overrides = []): Product
    {
        $category = Category::factory()->create(['name' => 'Laptops']);
        $brand = Brand::factory()->create();

        if ($overrides['inactive_brand'] ?? false) {
            $brand->forceFill(['is_active' => false])->save();
            unset($overrides['inactive_brand']);
        }

        $published = $overrides['is_published'] ?? true;
        unset($overrides['is_published']);
        $product = Product::factory()->create(array_merge([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => $name,
            'slug' => str()->slug($name),
        ], $overrides));
        ProductPrice::factory()->create(['product_id' => $product->id, 'price' => $price]);
        $product->forceFill(['is_published' => $published, 'published_at' => $published ? now('UTC') : null])->save();

        return $product->refresh();
    }
}
