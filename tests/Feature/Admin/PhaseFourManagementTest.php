<?php

namespace Tests\Feature\Admin;

use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\ProductPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseFourManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_catalog_records_and_product_with_audited_initial_price(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.categories.store'), [
            'name' => 'أجهزة محمولة', 'sort_order' => 0, 'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));
        $category = Category::query()->firstOrFail();

        $this->post(route('admin.brands.store'), [
            'name' => 'Ibrolap', 'sort_order' => 0, 'is_active' => 1,
        ])->assertRedirect(route('admin.brands.index'));
        $brand = Brand::query()->firstOrFail();

        $this->post(route('admin.attributes.store'), [
            'name' => 'الذاكرة', 'input_type' => 'text', 'sort_order' => 0, 'is_filterable' => 0,
            'categories' => [$category->id], 'required_categories' => [$category->id],
        ])->assertRedirect(route('admin.attributes.index'));
        $attribute = Attribute::query()->firstOrFail();

        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'حاسوب اختبار',
            'sku' => 'TEST-100',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_featured' => 0,
            'price' => '1299.50',
            'reason' => 'السعر الأولي',
            'specifications' => [$attribute->id => '16 GB'],
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'TEST-100')->firstOrFail();
        $this->assertSame('1299.50', $product->productPrice->price);
        $this->assertDatabaseHas('price_histories', [
            'product_id' => $product->id,
            'old_price' => null,
            'new_price' => '1299.50',
            'changed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('product_attribute_values', [
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'value' => '16 GB',
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product.created', 'subject_id' => $product->id]);

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.categories.index'))->assertOk();
        $this->get(route('admin.categories.create'))->assertOk();
        $this->get(route('admin.categories.edit', $category))->assertOk();
        $this->get(route('admin.brands.index'))->assertOk();
        $this->get(route('admin.brands.create'))->assertOk();
        $this->get(route('admin.attributes.index'))->assertOk();
        $this->get(route('admin.attributes.create'))->assertOk();
        $this->get(route('admin.attributes.edit', $attribute))->assertOk();
        $this->get(route('admin.settings.edit'))->assertOk();
        $this->get(route('admin.products.index'))->assertOk();
        $this->get(route('admin.products.create'))->assertOk();
        $this->get(route('admin.products.edit', $product))->assertOk();
    }

    public function test_product_cannot_be_published_without_exactly_one_primary_image_and_a_price(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->makePricedProduct($admin);
        $this->actingAs($admin);

        $this->patch(route('admin.products.publication', $product), ['is_published' => 1])
            ->assertSessionHasErrors('publication');
        $this->assertFalse($product->fresh()->is_published);

        Storage::fake('public');
        $this->post(route('admin.products.images.store', $product), [
            'images' => [UploadedFile::fake()->image('front.png', 320, 240)],
            'alt_text' => 'واجهة الجهاز',
        ])->assertRedirect();

        $image = ProductImage::query()->firstOrFail();
        $this->assertStringEndsWith('.webp', $image->image_path);
        Storage::disk('public')->assertExists($image->image_path);
        $this->assertTrue($image->is_primary);

        $this->post(route('admin.products.images.store', $product), [
            'images' => [UploadedFile::fake()->image('back.png', 240, 320)],
            'alt_text' => 'خلف الجهاز',
        ])->assertRedirect();
        $secondImage = ProductImage::query()->whereKeyNot($image->id)->firstOrFail();

        $this->patch(route('admin.products.images.primary', [$product, $secondImage]))->assertRedirect();
        $this->assertTrue($secondImage->fresh()->is_primary);
        $this->assertFalse($image->fresh()->is_primary);

        $this->patch(route('admin.products.images.reorder', $product), [
            'image_ids' => [$secondImage->id, $image->id],
        ])->assertRedirect();
        $this->assertSame(0, $secondImage->fresh()->sort_order);
        $this->assertSame(1, $image->fresh()->sort_order);
        $this->get(route('admin.products.edit', $product))->assertOk();

        $oldPath = $image->image_path;
        $this->put(route('admin.products.images.replace', [$product, $image]), [
            'image' => UploadedFile::fake()->image('replacement.png', 300, 300),
            'alt_text' => 'صورة محدثة',
        ])->assertRedirect();
        $this->assertStringEndsWith('.webp', $image->fresh()->image_path);
        Storage::disk('public')->assertMissing($oldPath);

        $this->delete(route('admin.products.images.destroy', [$product, $secondImage]))->assertRedirect();
        $this->assertTrue($image->fresh()->is_primary);

        $this->patch(route('admin.products.publication', $product), ['is_published' => 1])->assertRedirect();
        $this->assertTrue($product->fresh()->is_published);
    }

    public function test_editor_can_update_product_content_but_cannot_create_products_or_change_price(): void
    {
        $manager = User::factory()->manager()->create();
        $product = $this->makePricedProduct($manager);
        $editor = User::factory()->create();
        $this->actingAs($editor);

        $this->get(route('admin.products.index'))->assertOk();
        $this->get(route('admin.products.create'))->assertForbidden();
        $this->get(route('admin.settings.edit'))->assertForbidden();

        $this->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'name' => 'اسم محدث',
            'slug' => $product->slug,
            'sku' => $product->sku,
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_featured' => 0,
            'price' => '1.00',
        ])->assertRedirect();

        $this->assertSame('اسم محدث', $product->fresh()->name);
        $this->assertSame('100.00', $product->fresh()->productPrice->price);
    }

    public function test_admin_routes_require_an_active_authenticated_user_and_registration_is_not_exposed(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();

        $inactive = User::factory()->inactive()->create();
        $this->post(route('login'), ['email' => $inactive->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_settings_changes_are_saved_and_logged(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'settings' => [
                'business_name' => 'إبرولاب للإلكترونيات',
                'whatsapp_number' => '+966500000000',
                'primary_color' => '#12304a',
            ],
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('settings', ['setting_key' => 'business_name', 'value' => 'إبرولاب للإلكترونيات']);
        $this->assertDatabaseHas('settings', ['setting_key' => 'whatsapp_number', 'value' => '+966500000000']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'setting.updated']);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'settings' => ['usd_to_try_rate' => '0'],
        ])->assertSessionHasErrors('settings.usd_to_try_rate');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'settings' => ['usd_to_try_rate' => '35.50'],
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('settings', ['setting_key' => 'usd_to_try_rate', 'value' => '35.50']);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'settings' => ['usd_to_try_rate' => ''],
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('settings', ['setting_key' => 'usd_to_try_rate', 'value' => null]);

        $this->actingAs($admin)->from(route('admin.dashboard'))
            ->patch(route('admin.settings.exchange-rate.update'), ['usd_to_try_rate' => '36.25'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('settings', ['setting_key' => 'usd_to_try_rate', 'value' => '36.25']);
    }

    private function makePricedProduct(User $actor): Product
    {
        $category = Category::query()->create(['name' => 'أجهزة', 'slug' => 'devices', 'is_active' => true]);
        $brand = Brand::query()->create(['name' => 'Brand', 'slug' => 'brand', 'is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Test product',
            'slug' => 'test-product',
            'sku' => 'TEST-PRICE-1',
            'condition_status' => 'new',
            'availability_status' => 'available',
        ]);
        app(ProductPricingService::class)->setInitialPrice($product, '100.00', $actor);

        return $product;
    }
}
