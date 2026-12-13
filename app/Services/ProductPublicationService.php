<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductPublicationService
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function setPublished(Product $product, bool $published, User $actor): Product
    {
        return DB::transaction(function () use ($product, $published, $actor): Product {
            $locked = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            if ($published) {
                $primaryCount = $locked->images()->where('is_primary', true)->count();

                if ($primaryCount !== 1 || ! $locked->productPrice()->exists()) {
                    throw ValidationException::withMessages([
                        'publication' => __('products.publish_requires_image_and_price'),
                    ]);
                }
            }

            $locked->forceFill([
                'is_published' => $published,
                'published_at' => $published ? ($locked->published_at ?? CarbonImmutable::now('UTC')) : null,
            ])->save();

            $this->activityLogService->record(
                $published ? 'product.published' : 'product.unpublished',
                $locked,
                $published ? 'Product published.' : 'Product unpublished.',
                ['is_published' => $published],
                $actor,
            );

            return $locked->refresh();
        });
    }
}
