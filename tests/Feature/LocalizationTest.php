<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_turkish_visitor_is_auto_detected_by_accept_language_and_sees_ltr_turkish(): void
    {
        $response = $this->withHeaders(['Accept-Language' => 'tr-TR,tr;q=0.9,en-US;q=0.8'])
            ->get('/');

        $response->assertOk()
            ->assertHeader('Vary', 'Accept-Language')
            ->assertSee('<html lang="tr" dir="ltr">', false)
            ->assertSee('Fiyatlar')
            ->assertSee('Fırsatlar');
    }

    public function test_arab_visitor_is_auto_detected_by_accept_language_and_sees_rtl_arabic(): void
    {
        $response = $this->withHeaders(['Accept-Language' => 'ar-SA,ar;q=0.9,en;q=0.8'])
            ->get('/');

        $response->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('الأسعار')
            ->assertSee('العروض');
    }

    public function test_geoip_country_header_auto_detects_turkish_and_arabic_visitors(): void
    {
        $this->withHeaders(['CF-IPCountry' => 'TR'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="tr" dir="ltr">', false);

        $this->flushSession();

        $this->withHeaders(['CF-IPCountry' => 'SA'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false);
    }

    public function test_language_switcher_persists_manual_choice_over_browser_language(): void
    {
        $this->withHeaders(['Accept-Language' => 'ar-SA,ar;q=0.9'])
            ->from('/')
            ->post(route('locale.switch'), ['locale' => 'tr'])
            ->assertRedirect('/')
            ->assertCookie('app_locale', 'tr')
            ->assertSessionHas('locale', 'tr');

        $this->withHeaders(['Accept-Language' => 'ar-SA,ar;q=0.9'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="tr" dir="ltr">', false)
            ->assertSee('Fiyatlar');

        $this->from('/')
            ->post(route('locale.switch'), ['locale' => 'ar'])
            ->assertRedirect('/')
            ->assertCookie('app_locale', 'ar');

        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('الأسعار');
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->from('/')
            ->post(route('locale.switch'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }

    public function test_turkish_translation_files_have_full_key_parity_with_arabic(): void
    {
        $arJson = json_decode((string) file_get_contents(lang_path('ar.json')), true, 512, JSON_THROW_ON_ERROR);
        $trJson = json_decode((string) file_get_contents(lang_path('tr.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([], array_diff_key($arJson, $trJson), 'Missing keys in lang/tr.json');

        foreach (glob(lang_path('ar/*.php')) as $arFile) {
            $name = basename($arFile);
            $trFile = lang_path('tr/'.$name);
            $this->assertFileExists($trFile);

            $arKeys = array_keys(\Illuminate\Support\Arr::dot(require $arFile));
            $trKeys = array_keys(\Illuminate\Support\Arr::dot(require $trFile));

            $this->assertSame([], array_values(array_diff($arKeys, $trKeys)), "Missing keys in lang/tr/{$name}");
        }
    }

    public function test_catalog_categories_attributes_and_products_localize_to_turkish(): void
    {
        $category = \App\Models\Category::factory()->create([
            'name' => 'أجهزة حاسوب محمولة',
            'slug' => 'laptops',
        ]);
        $brand = \App\Models\Brand::factory()->create(['name' => 'Lenovo']);
        $attribute = \App\Models\Attribute::factory()->create([
            'name' => 'مقاس الشاشة',
            'slug' => 'screen_size',
            'unit' => 'inch',
        ]);
        $product = \App\Models\Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'لابتوب عمل',
            'name_tr' => 'İş Dizüstü Bilgisayarı',
            'slug' => 'work-laptop-tr',
            'warranty' => 'سنة واحدة',
            'warranty_tr' => '1 Yıl Garanti',
            'is_published' => true,
            'published_at' => now('UTC'),
        ]);
        \App\Models\ProductPrice::factory()->create(['product_id' => $product->id, 'price' => '950.00']);
        \App\Models\ProductAttributeValue::factory()->create([
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'value' => '14',
        ]);

        $this->withHeaders(['Accept-Language' => 'tr-TR,tr;q=0.9'])
            ->get('/')
            ->assertOk()
            ->assertSee('Dizüstü Bilgisayarlar')
            ->assertSee('İş Dizüstü Bilgisayarı')
            ->assertDontSee('أجهزة حاسوب محمولة');

        $this->withHeaders(['Accept-Language' => 'tr-TR,tr;q=0.9'])
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Dizüstü Bilgisayarlar')
            ->assertSee('İş Dizüstü Bilgisayarı')
            ->assertSee('Ekran Boyutu')
            ->assertSee('14 inç')
            ->assertSee('1 Yıl Garanti');

        $this->withHeaders(['Accept-Language' => 'ar-SA,ar;q=0.9'])
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('أجهزة حاسوب محمولة')
            ->assertSee('لابتوب عمل')
            ->assertSee('مقاس الشاشة')
            ->assertSee('سنة واحدة');
    }

    public function test_offers_and_products_pages_respect_default_and_switched_arabic_locale(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false);

        $this->get(route('offers.index'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('العروض الخاصة');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('أسعار المنتجات');

        $this->withHeaders(['Accept-Language' => 'tr-TR,tr;q=0.9'])
            ->from('/')
            ->post(route('locale.switch'), ['locale' => 'ar'])
            ->assertRedirect('/');

        $this->withHeaders(['Accept-Language' => 'tr-TR,tr;q=0.9'])
            ->get(route('offers.index'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('العروض الخاصة');

        $this->withHeaders(['Accept-Language' => 'tr-TR,tr;q=0.9'])
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('أسعار المنتجات');
    }
}
