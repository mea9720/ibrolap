<?php

namespace Tests\Feature\Services;

use App\Enums\OfferStatus;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use App\Services\OfferService;
use App\Services\ProductPricingService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class OfferServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_offer_defaults_to_72_hours_and_snapshots_the_current_regular_price(): void
    {
        $product = $this->pricedProduct('100.00');
        $actor = User::factory()->admin()->create();

        $offer = app(OfferService::class)->create($product, '79.99', actor: $actor);

        $this->assertSame('100.00', $offer->regular_price_snapshot);
        $this->assertSame('79.99', $offer->offer_price);
        $this->assertSame(OfferStatus::Active, $offer->status);
        $this->assertTrue($offer->expires_at->equalTo($offer->starts_at->addHours(72)));
        $this->assertSame($actor->id, $offer->created_by);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'offer.created',
            'user_id' => $actor->id,
            'subject_type' => Offer::class,
            'subject_id' => $offer->id,
        ]);
    }

    public function test_future_offer_uses_custom_duration_and_is_scheduled(): void
    {
        $now = CarbonImmutable::parse('2026-11-24 12:00:00 UTC');
        CarbonImmutable::setTestNow($now);
        $product = $this->pricedProduct('200.00');
        $startsAt = $now->addHours(5);

        $offer = app(OfferService::class)->create($product, '150.00', $startsAt, 36);

        $this->assertSame(OfferStatus::Scheduled, $offer->status);
        $this->assertTrue($offer->starts_at->equalTo($startsAt));
        $this->assertTrue($offer->expires_at->equalTo($startsAt->addHours(36)));
    }

    public function test_offer_price_must_be_positive_and_less_than_the_regular_price(): void
    {
        $product = $this->pricedProduct('100.00');
        $service = app(OfferService::class);

        try {
            $service->create($product, '0');
            $this->fail('Zero offer price should be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Offer price must be greater than zero.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $service->create($product, '100.00');
    }

    public function test_non_positive_duration_is_rejected(): void
    {
        $product = $this->pricedProduct('100.00');

        $this->expectException(InvalidArgumentException::class);
        app(OfferService::class)->create($product, '50.00', durationHours: 0);
    }

    public function test_overlapping_scheduled_or_active_offers_are_rejected_but_adjacent_windows_are_allowed(): void
    {
        $product = $this->pricedProduct('100.00');
        $service = app(OfferService::class);
        $firstOffer = $service->create($product, '80.00');

        try {
            $service->create($product, '70.00', $firstOffer->starts_at->addHours(71), 24);
            $this->fail('An overlapping offer should be rejected.');
        } catch (DomainException) {
            $this->assertSame(1, Offer::query()->where('product_id', $product->id)->count());
        }

        $adjacentOffer = $service->create($product, '70.00', $firstOffer->expires_at, 24);

        $this->assertSame(OfferStatus::Scheduled, $adjacentOffer->status);
        $this->assertSame(2, Offer::query()->where('product_id', $product->id)->count());

        $this->expectException(DomainException::class);
        $service->create($product, '60.00', $adjacentOffer->starts_at->addHour(), 2);
    }

    public function test_regular_price_updates_do_not_change_an_existing_offer_snapshot(): void
    {
        $product = $this->pricedProduct('100.00');
        $offer = app(OfferService::class)->create($product, '80.00');

        app(ProductPricingService::class)->updatePrice($product, '120.00');

        $this->assertSame('120.00', $product->productPrice()->firstOrFail()->price);
        $this->assertSame('100.00', $offer->refresh()->regular_price_snapshot);
        $this->assertSame('80.00', $offer->offer_price);

        try {
            $offer->forceFill(['regular_price_snapshot' => '90.00'])->save();
            $this->fail('An offer snapshot must not be mutable after creation.');
        } catch (LogicException) {
            $this->assertSame('100.00', $offer->refresh()->regular_price_snapshot);
        }
    }

    public function test_cancelled_offer_is_hidden_and_cancellation_is_logged(): void
    {
        $product = $this->pricedProduct('100.00');
        $actor = User::factory()->manager()->create();
        $service = app(OfferService::class);
        $offer = $service->create($product, '80.00');

        $cancelled = $service->cancel($offer, $actor);

        $this->assertSame(OfferStatus::Cancelled, $cancelled->status);
        $this->assertNull($service->findCurrentlyActiveOffer($product));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'offer.cancelled',
            'user_id' => $actor->id,
            'subject_id' => $offer->id,
        ]);
    }

    public function test_active_offer_lookup_uses_the_utc_window_even_when_status_is_stale(): void
    {
        $now = CarbonImmutable::parse('2026-11-24 12:00:00 UTC');
        CarbonImmutable::setTestNow($now);
        $product = $this->pricedProduct('100.00');

        $notYetStarted = $this->createOffer($product, OfferStatus::Active, $now->addMinute(), $now->addHour());
        $expired = $this->createOffer($product, OfferStatus::Active, $now->subHour(), $now);
        $validButMarkedExpired = $this->createOffer($product, OfferStatus::Expired, $now->subMinutes(5), $now->addMinutes(30));
        $validButStillScheduled = $this->createOffer(
            $product,
            OfferStatus::Scheduled,
            $now->subMinute(),
            $now->addHour(),
        );

        $active = app(OfferService::class)->findCurrentlyActiveOffer($product);

        $this->assertNotSame($notYetStarted->id, $active?->id);
        $this->assertNotSame($expired->id, $active?->id);
        $this->assertSame($validButStillScheduled->id, $active?->id);
        $this->assertTrue(app(OfferService::class)->currentlyActiveOffersQuery()->whereKey($validButMarkedExpired->id)->exists());
        $this->assertSame(OfferStatus::Active, $validButMarkedExpired->fresh()->effectiveStatus());
    }

    private function pricedProduct(string $price): Product
    {
        $product = Product::factory()->create();
        app(ProductPricingService::class)->setInitialPrice($product, $price);

        return $product;
    }

    private function createOffer(
        Product $product,
        OfferStatus $status,
        CarbonImmutable $startsAt,
        CarbonImmutable $expiresAt,
    ): Offer {
        return Offer::factory()->for($product)->create([
            'regular_price_snapshot' => '100.00',
            'offer_price' => '80.00',
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'status' => $status,
        ]);
    }
}
