<?php

namespace Tests\Feature\Services;

use App\Enums\OfferStatus;
use App\Models\Offer;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfferLifecycleCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_command_activates_started_offers_and_expires_finished_offers(): void
    {
        $now = CarbonImmutable::parse('2026-11-24 12:00:00 UTC');
        CarbonImmutable::setTestNow($now);
        $product = Product::factory()->create();

        $scheduled = $this->makeOffer(
            $product,
            OfferStatus::Scheduled,
            $now->subMinute(),
            $now->addHour(),
        );
        $expired = $this->makeOffer(
            $product,
            OfferStatus::Active,
            $now->subHours(2),
            $now,
        );
        $cancelled = $this->makeOffer(
            $product,
            OfferStatus::Cancelled,
            $now->subHours(2),
            $now->subHour(),
        );

        $this->artisan('offers:sync-statuses')
            ->expectsOutput('Offer statuses synchronized: 1 activated, 1 expired.')
            ->assertExitCode(0);

        $this->assertSame(OfferStatus::Active, $scheduled->refresh()->status);
        $this->assertSame(OfferStatus::Expired, $expired->refresh()->status);
        $this->assertSame(OfferStatus::Cancelled, $cancelled->refresh()->status);
    }

    public function test_offer_status_command_is_scheduled_every_minute(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('offers:sync-statuses')
            ->assertExitCode(0);

        $scheduledEvent = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains($event->command ?? '', 'offers:sync-statuses'));

        $this->assertNotNull($scheduledEvent);
        $this->assertSame('* * * * *', $scheduledEvent->expression);
    }

    private function makeOffer(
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
