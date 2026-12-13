<?php

namespace Database\Seeders;

use App\Models\Attribute as ProductAttribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use App\Services\OfferService;
use App\Services\ProductPricingService;
use App\Services\PublicCatalogCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DemoCatalogSeeder extends Seeder
{
    /**
     * Seed a small, repeatable public catalog for local development and review.
     */
    public function run(
        ProductPricingService $pricing,
        OfferService $offers,
        PublicCatalogCache $catalogCache,
    ): void {
        $brandDefinitions = [
            'lenovo' => ['name' => 'Lenovo', 'description' => 'بيانات علامة تجارية تجريبية.'],
            'dell' => ['name' => 'Dell', 'description' => 'بيانات علامة تجارية تجريبية.'],
            'apple' => ['name' => 'Apple', 'description' => 'بيانات علامة تجارية تجريبية.'],
            'samsung' => ['name' => 'Samsung', 'description' => 'بيانات علامة تجارية تجريبية.'],
            'anker' => ['name' => 'Anker', 'description' => 'بيانات علامة تجارية تجريبية.'],
        ];

        $brands = [];

        foreach ($brandDefinitions as $slug => $definition) {
            $brands[$slug] = Brand::query()->firstOrCreate(
                ['slug' => $slug],
                [...$definition, 'is_active' => true],
            );
        }

        $categories = Category::query()->whereIn('slug', ['laptops', 'smartphones', 'accessories'])->get()->keyBy('slug');
        $attributes = ProductAttribute::query()->whereIn('slug', [
            'processor', 'memory', 'storage', 'screen_size', 'graphics', 'operating_system',
            'battery', 'camera', 'network', 'compatibility',
        ])->get()->keyBy('slug');

        $products = [
            [
                'sku' => 'DEMO-LEN-THINKPAD-E14', 'slug' => 'demo-lenovo-thinkpad-e14-gen-5',
                'name' => 'تجريبي | Lenovo ThinkPad E14 Gen 5', 'model' => 'ThinkPad E14 Gen 5',
                'brand' => 'lenovo', 'category' => 'laptops', 'kind' => 'laptop', 'price' => 3499,
                'featured' => true, 'warranty' => '12 شهر (تجريبي)', 'offer_discount' => 12,
                'short_description' => 'منتج تجريبي؛ المواصفات والسعر للتوضيح فقط.',
                'attributes' => [
                    'processor' => 'Intel Core i5-1335U', 'memory' => '16', 'storage' => '512',
                    'screen_size' => '14', 'graphics' => 'Intel Iris Xe', 'operating_system' => 'Windows 11',
                ],
            ],
            [
                'sku' => 'DEMO-DEL-INSPIRON-5430', 'slug' => 'demo-dell-inspiron-14-5430',
                'name' => 'تجريبي | Dell Inspiron 14 5430', 'model' => 'Inspiron 14 5430',
                'brand' => 'dell', 'category' => 'laptops', 'kind' => 'laptop', 'price' => 3199,
                'featured' => false, 'warranty' => '12 شهر (تجريبي)', 'offer_discount' => null,
                'short_description' => 'منتج تجريبي؛ المواصفات والسعر للتوضيح فقط.',
                'attributes' => [
                    'processor' => 'Intel Core i7-1360P', 'memory' => '16', 'storage' => '512',
                    'screen_size' => '14', 'graphics' => 'Intel Iris Xe', 'operating_system' => 'Windows 11',
                ],
            ],
            [
                'sku' => 'DEMO-APL-MACBOOK-AIR-M3', 'slug' => 'demo-apple-macbook-air-13-m3',
                'name' => 'تجريبي | Apple MacBook Air 13 M3', 'model' => 'MacBook Air 13 M3',
                'brand' => 'apple', 'category' => 'laptops', 'kind' => 'laptop', 'price' => 4999,
                'featured' => true, 'warranty' => '12 شهر (تجريبي)', 'offer_discount' => 10,
                'short_description' => 'منتج تجريبي؛ المواصفات والسعر للتوضيح فقط.',
                'attributes' => [
                    'processor' => 'Apple M3', 'memory' => '8', 'storage' => '256',
                    'screen_size' => '13.6', 'graphics' => 'Apple GPU 8-core', 'operating_system' => 'macOS',
                ],
            ],
            [
                'sku' => 'DEMO-SAM-GALAXY-A55', 'slug' => 'demo-samsung-galaxy-a55-5g',
                'name' => 'تجريبي | Samsung Galaxy A55 5G', 'model' => 'Galaxy A55 5G',
                'brand' => 'samsung', 'category' => 'smartphones', 'kind' => 'phone', 'price' => 1599,
                'featured' => true, 'warranty' => '12 شهر (تجريبي)', 'offer_discount' => 15,
                'short_description' => 'منتج تجريبي؛ المواصفات والسعر للتوضيح فقط.',
                'attributes' => [
                    'processor' => 'Exynos 1480', 'memory' => '8', 'storage' => '256', 'screen_size' => '6.6',
                    'battery' => '5000', 'camera' => '50 MP + 12 MP + 5 MP',
                    'operating_system' => 'Android 14', 'network' => '5G',
                ],
            ],
            [
                'sku' => 'DEMO-APL-IPHONE-15', 'slug' => 'demo-apple-iphone-15-128gb',
                'name' => 'تجريبي | Apple iPhone 15 128GB', 'model' => 'iPhone 15',
                'brand' => 'apple', 'category' => 'smartphones', 'kind' => 'phone', 'price' => 3299,
                'featured' => false, 'warranty' => '12 شهر (تجريبي)', 'offer_discount' => null,
                'short_description' => 'منتج تجريبي؛ المواصفات والسعر للتوضيح فقط.',
                'attributes' => [
                    'processor' => 'Apple A16 Bionic', 'memory' => '6', 'storage' => '128', 'screen_size' => '6.1',
                    'camera' => '48 MP + 12 MP', 'operating_system' => 'iOS 17', 'network' => '5G',
                ],
            ],
            [
                'sku' => 'DEMO-ANK-USB-C-HUB-555', 'slug' => 'demo-anker-555-usb-c-hub',
                'name' => 'تجريبي | Anker 555 USB-C Hub', 'model' => '555 USB-C Hub',
                'brand' => 'anker', 'category' => 'accessories', 'kind' => 'accessory', 'price' => 299,
                'featured' => false, 'warranty' => '6 أشهر (تجريبي)', 'offer_discount' => null,
                'short_description' => 'ملحق تجريبي؛ المواصفات والسعر للتوضيح فقط.',
                'attributes' => ['compatibility' => 'أجهزة USB-C'],
            ],
        ];

        $seededProducts = [];

        foreach ($products as $definition) {
            $category = $categories->get($definition['category']);
            $brand = $brands[$definition['brand']];

            if ($category === null || ! $attributes->has(array_key_first($definition['attributes']))) {
                throw new RuntimeException('Run CategorySeeder and AttributeSeeder before DemoCatalogSeeder.');
            }

            $product = Product::query()->firstOrCreate(
                ['sku' => $definition['sku']],
                [
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'name' => $definition['name'],
                    'slug' => $definition['slug'],
                    'model' => $definition['model'],
                    'short_description' => $definition['short_description'],
                    'description' => 'هذه بيانات وصورة تجريبية لعرض واجهة المتجر أثناء التطوير. المواصفات والأسعار توضيحية وليست عرضًا تجاريًا.',
                    'condition_status' => 'new',
                    'availability_status' => 'available',
                    'warranty' => $definition['warranty'],
                    'is_featured' => $definition['featured'],
                    'meta_title' => $definition['name'],
                    'meta_description' => $definition['short_description'],
                ],
            );

            if (! $product->productPrice()->exists()) {
                $pricing->setInitialPrice($product, $definition['price'], reason: 'Demo catalog seed.');
            }

            foreach ($definition['attributes'] as $attributeSlug => $value) {
                $attribute = $attributes->get($attributeSlug);

                if ($attribute === null) {
                    throw new RuntimeException("The demo catalog is missing the '{$attributeSlug}' attribute.");
                }

                $product->productAttributeValues()->firstOrCreate(
                    ['attribute_id' => $attribute->id],
                    ['value' => $value],
                );
            }

            $image = $product->images()->where('is_primary', true)->first();

            if ($image === null) {
                $image = $product->images()->orderBy('sort_order')->first();

                if ($image !== null) {
                    $image->forceFill(['is_primary' => true])->save();
                } else {
                    $path = 'demo/products/'.Str::slug($definition['sku']).'.svg';
                    $this->ensureDemoImage($path, $definition['kind'], $brand->name, $definition['model']);
                    $product->images()->create([
                        'image_path' => $path,
                        'alt_text' => 'صورة تجريبية للمنتج '.$definition['model'],
                        'sort_order' => 0,
                        'is_primary' => true,
                    ]);
                }
            }

            if (! $product->is_published) {
                $product->forceFill(['is_published' => true, 'published_at' => CarbonImmutable::now('UTC')])->save();
            }

            $seededProducts[$definition['sku']] = [$product->refresh(), $definition['offer_discount']];
        }

        foreach ($seededProducts as [$product, $discount]) {
            if ($discount === null) {
                continue;
            }

            $regularPrice = (float) $product->productPrice()->value('price');
            $offerPrice = floor($regularPrice * (100 - $discount)) / 100;

            if ($offerPrice <= 0 || $offerPrice >= $regularPrice) {
                continue;
            }

            $startsAt = CarbonImmutable::now('UTC');
            $expiresAt = $startsAt->addHours(72);
            $hasOverlappingOffer = Offer::query()
                ->where('product_id', $product->id)
                ->where('status', '!=', 'cancelled')
                ->where('starts_at', '<', $expiresAt)
                ->where('expires_at', '>', $startsAt)
                ->exists();

            if (! $hasOverlappingOffer) {
                $offers->create($product, number_format($offerPrice, 2, '.', ''), $startsAt, 72);
            }
        }

        // DatabaseSeeder suppresses Eloquent events, so explicitly refresh the public catalog cache.
        $catalogCache->invalidate();
    }

    private function ensureDemoImage(string $path, string $kind, string $brand, string $model): void
    {
        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            return;
        }

        $brand = htmlspecialchars($brand, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $model = htmlspecialchars($model, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $illustration = match ($kind) {
            'phone' => '<rect x="350" y="112" width="200" height="400" rx="34" fill="#F8FAFC"/><rect x="363" y="135" width="174" height="350" rx="23" fill="#CBD5E1"/><circle cx="450" cy="498" r="6" fill="#64748B"/>',
            'accessory' => '<rect x="286" y="238" width="328" height="190" rx="28" fill="#F8FAFC"/><rect x="326" y="278" width="52" height="32" rx="5" fill="#64748B"/><rect x="402" y="278" width="52" height="32" rx="5" fill="#64748B"/><rect x="478" y="278" width="52" height="32" rx="5" fill="#64748B"/><path d="M450 428v55c0 20 18 36 38 36h52" fill="none" stroke="#F8FAFC" stroke-width="16" stroke-linecap="round"/>',
            default => '<rect x="270" y="140" width="360" height="250" rx="18" fill="#F8FAFC"/><rect x="286" y="156" width="328" height="218" rx="9" fill="#CBD5E1"/><path d="M245 407h410l-45 66H290z" fill="#F8FAFC"/>',
        };

        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="900" height="680" viewBox="0 0 900 680" role="img" aria-label="Demo product image">
              <defs>
                <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#0f766e"/><stop offset="1" stop-color="#164e63"/></linearGradient>
                <radialGradient id="glow"><stop stop-color="#5eead4" stop-opacity=".42"/><stop offset="1" stop-color="#5eead4" stop-opacity="0"/></radialGradient>
              </defs>
              <rect width="900" height="680" rx="42" fill="url(#bg)"/>
              <circle cx="450" cy="306" r="300" fill="url(#glow)"/>
              <g>$illustration</g>
              <rect x="38" y="38" width="112" height="38" rx="19" fill="#ffffff" fill-opacity=".18"/>
              <text x="94" y="63" text-anchor="middle" fill="#fff" font-family="Arial,sans-serif" font-size="17" font-weight="700">DEMO</text>
              <text x="450" y="574" text-anchor="middle" fill="#fff" font-family="Arial,sans-serif" font-size="22" font-weight="700">$brand</text>
              <text x="450" y="612" text-anchor="middle" fill="#ccfbf1" font-family="Arial,sans-serif" font-size="19">$model</text>
            </svg>
            SVG;

        if (! $disk->put($path, $svg)) {
            throw new RuntimeException("Unable to write demo image at {$path}.");
        }
    }
}
