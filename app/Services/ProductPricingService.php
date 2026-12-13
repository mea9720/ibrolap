<?php

namespace App\Services;

use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

class ProductPricingService
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function setInitialPrice(
        Product $product,
        string|int $price,
        ?User $actor = null,
        ?string $reason = null,
    ): ProductPrice {
        $normalizedPrice = Money::normalize($price);
        $actor ??= Auth::user();

        if (! $product->exists) {
            throw new LogicException('A saved product is required before setting its price.');
        }

        return DB::transaction(function () use ($product, $normalizedPrice, $actor, $reason): ProductPrice {
            // Serialize first-price writers even when no product_prices row exists yet.
            $lockedProduct = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedProduct->productPrice()->lockForUpdate()->exists()) {
                throw new LogicException('The product already has a regular price.');
            }

            $priceRecord = $lockedProduct->productPrice()->create([
                'price' => $normalizedPrice,
                'updated_by' => $actor?->getKey(),
            ]);

            $this->recordPriceHistory($lockedProduct, null, $normalizedPrice, $actor, $reason);
            $this->activityLogService->record(
                'product.price.created',
                $lockedProduct,
                'Initial regular price set.',
                ['old_price' => null, 'new_price' => $normalizedPrice, 'reason' => $reason],
                $actor,
            );

            return $priceRecord;
        });
    }

    public function updatePrice(
        Product $product,
        string|int $price,
        ?User $actor = null,
        ?string $reason = null,
    ): ProductPrice {
        $normalizedPrice = Money::normalize($price);
        $actor ??= Auth::user();

        if (! $product->exists) {
            throw new LogicException('A saved product is required before updating its price.');
        }

        return DB::transaction(function () use ($product, $normalizedPrice, $actor, $reason): ProductPrice {
            $lockedProduct = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $priceRecord = $lockedProduct->productPrice()->lockForUpdate()->first();

            if ($priceRecord === null) {
                throw new LogicException('The product does not have an initial regular price.');
            }

            $oldPrice = Money::normalize($priceRecord->price);

            if ($oldPrice === $normalizedPrice) {
                return $priceRecord;
            }

            $priceRecord->forceFill([
                'price' => $normalizedPrice,
                'updated_by' => $actor?->getKey(),
            ])->save();

            $this->recordPriceHistory($lockedProduct, $oldPrice, $normalizedPrice, $actor, $reason);
            $this->activityLogService->record(
                'product.price.updated',
                $lockedProduct,
                'Regular price updated.',
                ['old_price' => $oldPrice, 'new_price' => $normalizedPrice, 'reason' => $reason],
                $actor,
            );

            return $priceRecord->refresh();
        });
    }

    private function recordPriceHistory(
        Product $product,
        ?string $oldPrice,
        string $newPrice,
        ?User $actor,
        ?string $reason,
    ): PriceHistory {
        return $product->priceHistories()->create([
            'old_price' => $oldPrice,
            'new_price' => $newPrice,
            'changed_by' => $actor?->getKey(),
            'reason' => $reason,
            'created_at' => CarbonImmutable::now('UTC'),
        ]);
    }
}
