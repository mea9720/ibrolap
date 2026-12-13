<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class PublicCatalogService
{
    public function __construct(
        private readonly OfferService $offers,
        private readonly WhatsAppUrlService $whatsapp,
        private readonly PublicCatalogCache $cache,
    ) {}

    /** @return Builder<Product> */
    public function publishedProductsQuery(): Builder
    {
        return Product::query()
            ->where('is_published', true)
            ->whereHas('productPrice')
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->whereHas('brand', fn (Builder $query) => $query->where('is_active', true));
    }

    /** @return Builder<Offer> */
    public function activeOffersQuery(): Builder
    {
        return $this->offers->currentlyActiveOffersQuery()
            ->whereHas('product', fn (Builder $query) => $this->applyPublishedProductConstraints($query));
    }

    /** @return Collection<int, array{attribute: \App\Models\Attribute, values: array<int, string>}> */
    public function filterableAttributes(?int $categoryId = null): Collection
    {
        return $this->cache->filterableAttributes($categoryId);
    }

    /** @param iterable<int> $productIds
     * @return Collection<int, Offer>
     */
    public function activeOffersFor(iterable $productIds): Collection
    {
        $ids = collect($productIds)->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return $this->activeOffersQuery()->whereIn('product_id', $ids)->get()->keyBy('product_id');
    }

    /** @return array<string, string|null> */
    public function settings(): array
    {
        return $this->cache->settings();
    }

    /** @return Collection<int, Category> */
    public function activeCategories(): Collection
    {
        return $this->cache->activeCategories();
    }

    /** @return Collection<int, Brand> */
    public function activeBrandsWithProducts(): Collection
    {
        return $this->cache->activeBrandsWithProducts();
    }

    /** @param \Closure(): Builder<Product> $selection
     * @param  list<string>  $relations
     * @return Collection<int, Product>
     */
    public function homeProducts(string $section, \Closure $selection, array $relations): Collection
    {
        return $this->cache->homeProducts($section, $selection, $relations);
    }

    public function whatsappUrl(Product $product, ?Offer $offer = null): ?string
    {
        try {
            return $this->whatsapp->forProductWithOffer($product, route('products.show', $product->slug), $offer);
        } catch (DomainException|InvalidArgumentException) {
            return null;
        }
    }

    /** @param Builder<Product> $query
     * @return Builder<Product>
     */
    private function applyPublishedProductConstraints(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereHas('productPrice')
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->whereHas('brand', fn (Builder $brand) => $brand->where('is_active', true));
    }
}
