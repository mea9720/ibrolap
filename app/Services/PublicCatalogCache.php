<?php

namespace App\Services;

use App\Enums\AttributeInputType;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\Setting;
use Closure;
use DateInterval;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PublicCatalogCache
{
    public function invalidate(): void
    {
        Cache::forget('public.catalog.version');
    }

    public function remember(string $name, DateTimeInterface|DateInterval|int $ttl, Closure $callback): mixed
    {
        return Cache::remember($this->key($name), $ttl, $callback);
    }

    /** @return array<string, string|null> */
    public function settings(): array
    {
        return Cache::remember($this->key('settings'), now()->addHour(), fn () => Setting::query()->pluck('value', 'setting_key')->all());
    }

    /** @return Collection<int, Category> */
    public function activeCategories(): Collection
    {
        return Cache::remember($this->key('categories'), now()->addMinutes(30), fn () => Category::query()
            ->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get());
    }

    /** @return Collection<int, Brand> */
    public function activeBrandsWithProducts(): Collection
    {
        return Cache::remember($this->key('brands'), now()->addMinutes(30), fn () => Brand::query()
            ->where('is_active', true)
            ->whereHas('products', fn (Builder $query) => $query->where('is_published', true)
                ->whereHas('productPrice')
                ->whereHas('category', fn (Builder $category) => $category->where('is_active', true)))
            ->orderBy('name')->limit(30)->get());
    }

    /** @param Closure(): Builder<Product> $selection
     * @param  list<string>  $relations
     * @return Collection<int, Product>
     */
    public function homeProducts(string $section, Closure $selection, array $relations): Collection
    {
        $ids = Cache::remember($this->key('home.'.$section), now()->addMinutes(10), fn () => $selection()->pluck('id')->all());

        if ($ids === []) {
            return collect();
        }

        $products = Product::query()->whereIn('id', $ids)->where('is_published', true)
            ->whereHas('productPrice')
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
            ->whereHas('brand', fn (Builder $brand) => $brand->where('is_active', true))
            ->with($relations)->get()->keyBy('id');

        return collect($ids)->map(fn (int $id) => $products->get($id))->filter()->values();
    }

    /**
     * @return Collection<int, array{attribute: Attribute, values: array<int, string>}>
     */
    public function filterableAttributes(?int $categoryId = null): Collection
    {
        $cacheKey = 'filterable_attributes.'.($categoryId ?? 'all');

        return Cache::remember($this->key($cacheKey), now()->addMinutes(30), function () use ($categoryId): Collection {
            $attributes = Attribute::query()
                ->where('is_filterable', true)
                ->when($categoryId !== null, fn (Builder $query) => $query->whereHas(
                    'categories',
                    fn (Builder $categories) => $categories->where('categories.id', $categoryId),
                ))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($attributes->isEmpty()) {
                return collect();
            }

            $valuesByAttribute = ProductAttributeValue::query()
                ->select(['attribute_id', 'value'])
                ->whereIn('attribute_id', $attributes->pluck('id'))
                ->whereNotNull('value')
                ->where('value', '!=', '')
                ->whereHas('product', function (Builder $productQuery) use ($categoryId): void {
                    $productQuery->where('is_published', true)
                        ->whereHas('productPrice')
                        ->whereHas('category', fn (Builder $category) => $category->where('is_active', true))
                        ->whereHas('brand', fn (Builder $brand) => $brand->where('is_active', true))
                        ->when($categoryId !== null, fn (Builder $query) => $query->where('category_id', $categoryId));
                })
                ->distinct()
                ->get()
                ->groupBy('attribute_id');

            return $attributes->map(function (Attribute $attribute) use ($valuesByAttribute): array {
                $rawValues = $valuesByAttribute->get($attribute->id, collect())
                    ->pluck('value')
                    ->map(fn ($value) => trim((string) $value))
                    ->filter(fn (string $value) => $value !== '')
                    ->unique()
                    ->values();

                $sortedValues = match ($attribute->input_type) {
                    AttributeInputType::Number => $rawValues->sort(fn (string $a, string $b) => (float) $a <=> (float) $b),
                    AttributeInputType::Boolean => $rawValues->sortByDesc(fn (string $value) => $value),
                    default => $rawValues->sort(fn (string $a, string $b) => strnatcasecmp($a, $b)),
                };

                return [
                    'attribute' => $attribute,
                    'values' => $sortedValues->values()->all(),
                ];
            })->filter(fn (array $item) => $item['values'] !== [])->values();
        });
    }

    private function key(string $name): string
    {
        $version = Cache::rememberForever('public.catalog.version', fn () => (string) Str::uuid());

        return 'public.catalog.'.$version.'.'.$name;
    }
}
