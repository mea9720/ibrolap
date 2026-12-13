<?php

namespace Tests\Feature\Admin;

use App\Enums\OfferStatus;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use App\Services\OfferService;
use App\Services\ProductPricingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFivePricingOffersTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_manager_can_update_price_and_open_immutable_price_history(): void
    {
        $manager = User::factory()->manager()->create();
        $product = $this->pricedProduct('100.00', $manager);
        $this->actingAs($manager);

        $this->get(route('admin.products.price-history', $product))
            ->assertOk()
            ->assertSee('$100.00');

        $this->put(route('admin.products.price.update', $product), [
            'price' => '125.50',
            'reason' => 'تحديث تكلفة المورد',
        ])->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame('125.50', $product->fresh()->productPrice->price);
        $this->assertDatabaseHas('price_histories', [
            'product_id' => $product->id,
            'old_price' => '100.00',
            'new_price' => '125.50',
            'changed_by' => $manager->id,
            'reason' => 'تحديث تكلفة المورد',
        ]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'product.price.updated', 'user_id' => $manager->id]);
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('$125.50');

        $this->put(route('admin.products.price.update', $product), ['price' => '-1.00'])
            ->assertSessionHasErrors('price');
        $this->assertSame('125.50', $product->fresh()->productPrice->price);

        $this->put(route('admin.products.price.update', $product), ['price' => '125.50'])
            ->assertRedirect(route('admin.products.edit', $product));
        $this->assertSame(2, $product->priceHistories()->count());
    }

    public function test_offer_form_uses_current_price_and_default_duration_is_72_hours(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-24 10:00:00 UTC'));
        $manager = User::factory()->manager()->create();
        $product = $this->pricedProduct('200.00', $manager);
        $this->actingAs($manager);

        $this->get(route('admin.offers.create'))->assertOk()->assertSee('200.00');
        $this->post(route('admin.offers.store'), [
            'product_id' => $product->id,
            'offer_price' => '159.99',
        ])->assertRedirect(route('admin.offers.index'));

        $offer = Offer::query()->firstOrFail();
        $this->assertSame('200.00', $offer->regular_price_snapshot);
        $this->assertSame('159.99', $offer->offer_price);
        $this->assertSame(OfferStatus::Active, $offer->status);
        $this->assertTrue($offer->expires_at->equalTo($offer->starts_at->addHours(72)));
        $this->assertSame($manager->id, $offer->created_by);
        $this->assertDatabaseHas('activity_logs', ['action' => 'offer.created', 'user_id' => $manager->id]);
        $this->get(route('admin.offers.index', ['status' => 'active']))->assertOk()->assertSee($product->name);
    }

    public function test_admin_can_schedule_a_future_offer_in_riyadh_time_and_cancel_it(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-24 10:00:00 UTC'));
        $admin = User::factory()->admin()->create();
        $product = $this->pricedProduct('500.00', $admin);
        $this->actingAs($admin);
        $startInput = CarbonImmutable::now('Asia/Riyadh')->addDay()->format('Y-m-d\TH:i');

        $this->post(route('admin.offers.store'), [
            'product_id' => $product->id,
            'offer_price' => '450.00',
            'starts_at' => $startInput,
            'duration_hours' => 24,
        ])->assertRedirect(route('admin.offers.index'));

        $offer = Offer::query()->firstOrFail();
        $expectedStart = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $startInput, 'Asia/Riyadh')->utc();
        $this->assertSame(OfferStatus::Scheduled, $offer->status);
        $this->assertTrue($offer->starts_at->equalTo($expectedStart));
        $this->assertTrue($offer->expires_at->equalTo($expectedStart->addHours(24)));

        $this->patch(route('admin.offers.cancel', $offer))->assertRedirect(route('admin.offers.index'));
        $this->assertSame(OfferStatus::Cancelled, $offer->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'offer.cancelled', 'subject_id' => $offer->id]);
    }

    public function test_overlapping_or_invalid_offers_are_rejected_without_persisting_an_offer(): void
    {
        $manager = User::factory()->manager()->create();
        $product = $this->pricedProduct('300.00', $manager);
        $existing = app(OfferService::class)->create($product, '250.00', actor: $manager);
        $this->actingAs($manager);

        $this->post(route('admin.offers.store'), [
            'product_id' => $product->id,
            'offer_price' => '240.00',
        ])->assertSessionHasErrors('product_id');

        $this->post(route('admin.offers.store'), [
            'product_id' => $product->id,
            'offer_price' => '300.00',
        ])->assertSessionHasErrors('offer_price');

        $this->assertSame(1, Offer::query()->where('product_id', $product->id)->count());
        $this->assertSame(OfferStatus::Active, $existing->fresh()->status);
    }

    public function test_editor_cannot_view_or_change_prices_or_manage_offers(): void
    {
        $manager = User::factory()->manager()->create();
        $editor = User::factory()->create();
        $product = $this->pricedProduct('99.00', $manager);
        $offer = app(OfferService::class)->create($product, '89.00', actor: $manager);
        $this->actingAs($editor);

        $this->get(route('admin.products.price-history', $product))->assertForbidden();
        $this->put(route('admin.products.price.update', $product), ['price' => '88.00'])->assertForbidden();
        $this->get(route('admin.offers.index'))->assertForbidden();
        $this->get(route('admin.offers.create'))->assertForbidden();
        $this->patch(route('admin.offers.cancel', $offer))->assertForbidden();
    }

    private function pricedProduct(string $price, User $actor): Product
    {
        $product = Product::factory()->create();
        app(ProductPricingService::class)->setInitialPrice($product, $price, $actor);

        return $product;
    }
}
