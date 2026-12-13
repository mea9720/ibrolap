<?php

namespace App\Services;

use App\Enums\OfferStatus;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class OfferService
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function create(
        Product $product,
        string|int $offerPrice,
        ?DateTimeInterface $startsAt = null,
        int $durationHours = 72,
        ?User $actor = null,
    ): Offer {
        if (! $product->exists) {
            throw new LogicException('A saved product is required before creating an offer.');
        }

        if ($durationHours <= 0) {
            throw new InvalidArgumentException('Offer duration must be a positive number of hours.');
        }

        $normalizedOfferPrice = Money::normalize($offerPrice);
        $requestedStart = $startsAt === null ? null : CarbonImmutable::createFromInterface($startsAt)->utc();
        $actor ??= Auth::user();

        return DB::transaction(function () use (
            $product,
            $normalizedOfferPrice,
            $requestedStart,
            $durationHours,
            $actor,
        ): Offer {
            // The product row is the shared lock for all offer writers, including when none exist yet.
            $lockedProduct = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $priceRecord = $lockedProduct->productPrice()->lockForUpdate()->first();

            if ($priceRecord === null) {
                throw new LogicException('The product needs a regular price before an offer can be created.');
            }

            $now = CarbonImmutable::now('UTC');
            $offerStart = $requestedStart ?? $now;
            $offerExpires = $offerStart->addHours($durationHours);

            if ($offerExpires->lessThanOrEqualTo($now)) {
                throw new InvalidArgumentException('An offer must expire in the future.');
            }

            $regularPrice = Money::normalize($priceRecord->price);

            if (Money::compare($normalizedOfferPrice, '0.00') <= 0) {
                throw new InvalidArgumentException('Offer price must be greater than zero.');
            }

            if (Money::compare($normalizedOfferPrice, $regularPrice) >= 0) {
                throw new InvalidArgumentException('Offer price must be lower than the current regular price.');
            }

            $overlappingOffer = Offer::query()
                ->where('product_id', $lockedProduct->getKey())
                ->where('status', '!=', OfferStatus::Cancelled->value)
                ->where('starts_at', '<', $offerExpires)
                ->where('expires_at', '>', $offerStart)
                ->lockForUpdate()
                ->first();

            if ($overlappingOffer !== null) {
                throw new DomainException('The product already has an overlapping scheduled or active offer.');
            }

            $status = $offerStart->lessThanOrEqualTo($now)
                ? OfferStatus::Active
                : OfferStatus::Scheduled;

            $offer = new Offer([
                'product_id' => $lockedProduct->getKey(),
                'offer_price' => $normalizedOfferPrice,
                'starts_at' => $offerStart,
                'expires_at' => $offerExpires,
                'status' => $status,
                'created_by' => $actor?->getKey(),
            ]);
            $offer->forceFill(['regular_price_snapshot' => $regularPrice])->save();

            $this->activityLogService->record(
                'offer.created',
                $offer,
                'Special offer created.',
                [
                    'regular_price_snapshot' => $regularPrice,
                    'offer_price' => $normalizedOfferPrice,
                    'starts_at' => $offerStart->toIso8601String(),
                    'expires_at' => $offerExpires->toIso8601String(),
                    'status' => $status->value,
                ],
                $actor,
            );

            return $offer;
        });
    }

    public function cancel(Offer|int $offer, ?User $actor = null): Offer
    {
        $offerId = $offer instanceof Offer ? $offer->getKey() : $offer;
        $actor ??= Auth::user();

        return DB::transaction(function () use ($offerId, $actor): Offer {
            $existingOffer = Offer::query()->findOrFail($offerId);

            Product::withTrashed()
                ->whereKey($existingOffer->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedOffer = Offer::query()->whereKey($offerId)->lockForUpdate()->firstOrFail();

            if ($lockedOffer->status === OfferStatus::Cancelled) {
                return $lockedOffer;
            }

            if ($lockedOffer->expires_at->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
                throw new DomainException('Expired offers cannot be cancelled.');
            }

            $lockedOffer->forceFill(['status' => OfferStatus::Cancelled])->save();

            $this->activityLogService->record(
                'offer.cancelled',
                $lockedOffer,
                'Special offer cancelled.',
                ['status' => OfferStatus::Cancelled->value],
                $actor,
            );

            return $lockedOffer->refresh();
        });
    }

    public function findCurrentlyActiveOffer(Product|int $product): ?Offer
    {
        $productId = $product instanceof Product ? $product->getKey() : $product;

        return $this->currentlyActiveOffersQuery()
            ->where('product_id', $productId)
            ->orderByDesc('starts_at')
            ->first();
    }

    /** @return Builder<Offer> */
    public function currentlyActiveOffersQuery(): Builder
    {
        $now = CarbonImmutable::now('UTC');

        return Offer::query()
            ->where('status', '!=', OfferStatus::Cancelled->value)
            ->where('starts_at', '<=', $now)
            ->where('expires_at', '>', $now);
    }

    /** @return array{activated: int, expired: int} */
    public function synchronizeStatuses(): array
    {
        return DB::transaction(function (): array {
            $now = CarbonImmutable::now('UTC');

            $expired = Offer::query()
                ->whereIn('status', [OfferStatus::Scheduled->value, OfferStatus::Active->value])
                ->where('expires_at', '<=', $now)
                ->update([
                    'status' => OfferStatus::Expired->value,
                    'updated_at' => $now,
                ]);

            $activated = Offer::query()
                ->where('status', OfferStatus::Scheduled->value)
                ->where('starts_at', '<=', $now)
                ->where('expires_at', '>', $now)
                ->update([
                    'status' => OfferStatus::Active->value,
                    'updated_at' => $now,
                ]);

            return ['activated' => $activated, 'expired' => $expired];
        });
    }
}
