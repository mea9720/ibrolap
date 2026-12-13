<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ProductPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_view_and_delete_supplier_unless_in_use(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.suppliers.store'), [
            'name' => 'شركة النخبة للحواسيب',
            'contact_name' => 'أحمد',
            'phone' => '+905551112233',
            'whatsapp' => '+905551112233',
            'email' => 'sales@elite.example',
            'address' => 'إسطنبول - الفاتح',
            'notes' => 'دفع نقدي عند الاستلام',
            'is_active' => 1,
        ])->assertRedirect(route('admin.suppliers.index'));

        $supplier = Supplier::query()->where('name', 'شركة النخبة للحواسيب')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', ['action' => 'supplier.created', 'subject_id' => $supplier->id]);

        $this->get(route('admin.suppliers.index'))
            ->assertOk()
            ->assertSee('شركة النخبة للحواسيب')
            ->assertSee('https://wa.me/905551112233');

        $this->get(route('admin.suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('شركة النخبة للحواسيب')
            ->assertSee('+905551112233');

        $this->put(route('admin.suppliers.update', $supplier), [
            'name' => 'شركة النخبة المحدودة',
            'contact_name' => 'محمد',
            'phone' => '+905551112244',
            'whatsapp' => '00905551112244',
            'email' => 'info@elite.example',
            'address' => 'أنقرة',
            'notes' => 'توصيل خلال 24 ساعة',
            'is_active' => 1,
        ])->assertRedirect(route('admin.suppliers.index'));

        $supplier->refresh();
        $this->assertSame('شركة النخبة المحدودة', $supplier->name);
        $this->assertSame('https://wa.me/905551112244', $supplier->whatsappUrl());

        $category = Category::query()->create(['name' => 'Laptops', 'slug' => 'laptops', 'is_active' => true]);
        $brand = Brand::query()->create(['name' => 'Lenovo', 'slug' => 'lenovo', 'is_active' => true]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'ThinkPad X1',
            'slug' => 'thinkpad-x1',
            'sku' => 'IBR-000100',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_published' => false,
            'is_featured' => false,
        ]);
        $product->suppliers()->attach($supplier->id, ['cost_price' => 950.00]);

        $this->from(route('admin.suppliers.index'))
            ->delete(route('admin.suppliers.destroy', $supplier))
            ->assertRedirect(route('admin.suppliers.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);

        $unusedSupplier = Supplier::query()->create(['name' => 'تاجر مؤقت', 'is_active' => true]);
        $this->delete(route('admin.suppliers.destroy', $unusedSupplier))
            ->assertRedirect(route('admin.suppliers.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('suppliers', ['id' => $unusedSupplier->id]);
    }

    public function test_admin_can_assign_and_update_multiple_suppliers_on_product_and_filter_products_by_supplier(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $category = Category::query()->create(['name' => 'لابتوبات', 'slug' => 'laptops', 'is_active' => true]);
        $brand = Brand::query()->create(['name' => 'HP', 'slug' => 'hp', 'is_active' => true]);
        $s1 = Supplier::query()->create(['name' => 'تاجر النخبة', 'phone' => '+905550001111', 'whatsapp' => '+905550001111', 'is_active' => true]);
        $s2 = Supplier::query()->create(['name' => 'شركة الأفق', 'phone' => '+905550002222', 'whatsapp' => '+905550002222', 'is_active' => true]);

        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'HP EliteBook 840',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_featured' => 0,
            'price' => '1150.00',
            'reason' => 'Initial price',
            'suppliers_present' => 1,
            'suppliers' => [$s1->id, $s2->id],
            'supplier_details' => [
                $s1->id => ['cost_price' => '980.50', 'notes' => 'متوفر باللون الفضي'],
                $s2->id => ['cost_price' => '995.00', 'notes' => 'ضمان سنة'],
            ],
        ])->assertRedirect();

        $product = Product::query()->where('name', 'HP EliteBook 840')->firstOrFail();

        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $s1->id,
            'cost_price' => '980.50',
            'notes' => 'متوفر باللون الفضي',
        ]);
        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $s2->id,
            'cost_price' => '995.00',
            'notes' => 'ضمان سنة',
        ]);

        // Unrelated second product to verify filtering
        $this->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'HP ProBook 450',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_featured' => 0,
            'price' => '800.00',
            'suppliers_present' => 1,
            'suppliers' => [$s1->id],
        ])->assertRedirect();

        // Update product keeping only s2 with new wholesale price
        $this->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'HP EliteBook 840 G10',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_featured' => 0,
            'suppliers_present' => 1,
            'suppliers' => [$s2->id],
            'supplier_details' => [
                $s2->id => ['cost_price' => '970.00', 'notes' => 'السعر المحدث'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseMissing('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $s1->id,
        ]);
        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $s2->id,
            'cost_price' => '970.00',
            'notes' => 'السعر المحدث',
        ]);

        // Updating product details WITHOUT suppliers_present preserves existing supplier links
        $this->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'HP EliteBook 840 G10 Plus',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_featured' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('product_supplier', [
            'product_id' => $product->id,
            'supplier_id' => $s2->id,
        ]);

        // Filter products by supplier_id=s2
        $this->get(route('admin.products.index', ['supplier_id' => $s2->id]))
            ->assertOk()
            ->assertSee('HP EliteBook 840 G10 Plus')
            ->assertSee('شركة الأفق')
            ->assertSee('+905550002222')
            ->assertDontSee('HP ProBook 450');

        // Supplier show page lists linked products with wholesale price
        $this->get(route('admin.suppliers.show', $s2))
            ->assertOk()
            ->assertSee('HP EliteBook 840 G10 Plus')
            ->assertSee('$970.00');
    }

    public function test_editor_can_view_suppliers_but_cannot_mutate_them_and_guests_are_redirected(): void
    {
        $supplier = Supplier::query()->create(['name' => 'تاجر التحقق', 'is_active' => true]);

        $this->get(route('admin.suppliers.index'))->assertRedirect(route('login'));

        $editor = User::factory()->create(); // default role: editor
        $this->actingAs($editor);

        $this->get(route('admin.suppliers.index'))->assertOk()->assertSee('تاجر التحقق');
        $this->get(route('admin.suppliers.show', $supplier))->assertOk();
        $this->get(route('admin.suppliers.create'))->assertForbidden();
        $this->post(route('admin.suppliers.store'), ['name' => 'Blocked', 'is_active' => 1])->assertForbidden();
        $this->put(route('admin.suppliers.update', $supplier), ['name' => 'Blocked', 'is_active' => 1])->assertForbidden();
        $this->delete(route('admin.suppliers.destroy', $supplier))->assertForbidden();

        $manager = User::factory()->manager()->create();
        $this->actingAs($manager);
        $this->post(route('admin.suppliers.store'), ['name' => 'تاجر المدير', 'is_active' => 1])
            ->assertRedirect(route('admin.suppliers.index'));
        $this->assertDatabaseHas('suppliers', ['name' => 'تاجر المدير']);
    }

    public function test_public_pages_never_expose_supplier_details(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Laptops', 'slug' => 'laptops', 'is_active' => true]);
        $brand = Brand::query()->create(['name' => 'Dell', 'slug' => 'dell', 'is_active' => true]);
        $supplier = Supplier::query()->create([
            'name' => 'Secret Wholesale Supplier',
            'contact_name' => 'Hidden Contact',
            'phone' => '+905559998877',
            'whatsapp' => '+905559998877',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Dell XPS 15',
            'slug' => 'dell-xps-15',
            'sku' => 'IBR-000200',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_published' => false,
            'is_featured' => true,
        ]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'image_path' => 'products/xps-15.webp',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        app(ProductPricingService::class)->setInitialPrice($product, '1599.00', $admin, 'Retail');
        $product->forceFill(['is_published' => true, 'published_at' => now('UTC')])->save();
        $product->suppliers()->attach($supplier->id, ['cost_price' => '1123.45', 'notes' => 'Confidential Margin Note']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Dell XPS 15')
            ->assertDontSee('Secret Wholesale Supplier')
            ->assertDontSee('905559998877')
            ->assertDontSee('1,123.45')
            ->assertDontSee('Confidential Margin Note');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('Secret Wholesale Supplier')
            ->assertDontSee('905559998877');

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Dell XPS 15')
            ->assertDontSee('Secret Wholesale Supplier')
            ->assertDontSee('905559998877')
            ->assertDontSee('Hidden Contact')
            ->assertDontSee('1,123.45')
            ->assertDontSee('1123.45')
            ->assertDontSee('Confidential Margin Note');

        $this->get('/compare')
            ->assertOk()
            ->assertDontSee('Secret Wholesale Supplier')
            ->assertDontSee('905559998877');

        $this->get('/offers')
            ->assertOk()
            ->assertDontSee('Secret Wholesale Supplier')
            ->assertDontSee('905559998877');
    }

    public function test_profit_margin_calculation_in_products_suppliers_and_offer_warnings(): void
    {
        $healthy = \App\Support\Money::calculateMargin('1000.00', '800.00');
        $this->assertSame(200.0, $healthy['profit']);
        $this->assertSame(20.0, $healthy['margin_percent']);
        $this->assertSame('healthy', $healthy['status']);

        $low = \App\Support\Money::calculateMargin('1000.00', '970.00');
        $this->assertSame(30.0, $low['profit']);
        $this->assertSame(3.0, $low['margin_percent']);
        $this->assertSame('low', $low['status']);

        $loss = \App\Support\Money::calculateMargin('750.00', '800.00');
        $this->assertSame(-50.0, $loss['profit']);
        $this->assertSame('loss', $loss['status']);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $category = Category::query()->create(['name' => 'لابتوبات', 'slug' => 'laptops', 'is_active' => true]);
        $brand = Brand::query()->create(['name' => 'Asus', 'slug' => 'asus', 'is_active' => true]);
        $supplier = Supplier::query()->create(['name' => 'تاجر الهامش', 'is_active' => true]);

        $product = Product::query()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Asus ZenBook 14',
            'slug' => 'asus-zenbook-14',
            'sku' => 'IBR-000500',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_published' => false,
            'is_featured' => false,
        ]);
        app(ProductPricingService::class)->setInitialPrice($product, '1000.00', $admin, 'Retail');
        $product->suppliers()->attach($supplier->id, ['cost_price' => '800.00']);

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('+$200.00', false)
            ->assertSee('(20.0%)', false);

        $this->get(route('admin.suppliers.show', $supplier))
            ->assertOk()
            ->assertSee('+$200.00', false)
            ->assertSee('(20.0%)', false);

        $this->get(route('admin.offers.create'))
            ->assertOk()
            ->assertSee('data-min-cost="800.00"', false)
            ->assertSee('data-max-cost="800.00"', false)
            ->assertSee('data-supplier-costs=', false)
            ->assertSee('800.00', false);

        // Creating an offer below supplier cost ($750 < $800) shows loss warning and negative margin badge
        $this->post(route('admin.offers.store'), [
            'product_id' => $product->id,
            'offer_price' => '750.00',
            'duration_hours' => 72,
        ])->assertRedirect(route('admin.offers.index'))
            ->assertSessionHas('warning', __('admin.offer_margin_loss_warning'));

        $this->get(route('admin.offers.index'))
            ->assertOk()
            ->assertSee('-$50.00', false);

        // Low-margin offer ($820 vs $800 cost => 2.4% < 5%) shows low-margin warning
        $product2 = Product::query()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Asus VivoBook 15',
            'slug' => 'asus-vivobook-15',
            'sku' => 'IBR-000501',
            'condition_status' => 'new',
            'availability_status' => 'available',
            'is_published' => false,
            'is_featured' => false,
        ]);
        app(ProductPricingService::class)->setInitialPrice($product2, '1000.00', $admin, 'Retail');
        $product2->suppliers()->attach($supplier->id, ['cost_price' => '800.00']);

        $this->post(route('admin.offers.store'), [
            'product_id' => $product2->id,
            'offer_price' => '820.00',
            'duration_hours' => 72,
        ])->assertRedirect(route('admin.offers.index'))
            ->assertSessionHas('warning', __('admin.offer_margin_low_warning'));
    }
}
