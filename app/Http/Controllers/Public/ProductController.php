<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ProductPrice;
use App\Models\ProductView;
use App\Services\PublicCatalogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, PublicCatalogService $catalog): View
    {
        $validator = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['nullable', Rule::in(['new', 'used', 'refurbished'])],
            'availability' => ['nullable', Rule::in(['available', 'unavailable', 'coming_soon'])],
            'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc'])],
            'specs' => ['nullable', 'array'],
            'specs.*' => ['nullable', 'string', 'max:255'],
        ]);
        $validator->after(function ($validator): void {
            $input = $validator->getData();
            if (isset($input['min_price'], $input['max_price']) && (float) $input['min_price'] > (float) $input['max_price']) {
                $validator->errors()->add('max_price', __('store.price_range_invalid'));
            }
        });
        $filters = $validator->validate();

        $selectedCategoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;
        $filterableAttributes = $catalog->filterableAttributes($selectedCategoryId);
        $allowedSpecIds = $filterableAttributes->map(fn (array $item) => $item['attribute']->id)->all();
        $selectedSpecs = collect($filters['specs'] ?? [])
            ->filter(fn ($value, $key) => is_string($value) && trim($value) !== '' && in_array((int) $key, $allowedSpecIds, true))
            ->mapWithKeys(fn ($value, $key) => [(int) $key => trim($value)])
            ->all();

        $query = $catalog->publishedProductsQuery()->with(['category', 'brand', 'primaryImage', 'productPrice']);
        $query->when(isset($filters['search']), fn (Builder $builder) => $builder->where(fn (Builder $matches) => $matches->where('name', 'like', '%'.$filters['search'].'%')->orWhere('model', 'like', '%'.$filters['search'].'%')));
        $query->when($filters['category_id'] ?? null, fn (Builder $builder, int $id) => $builder->where('category_id', $id));
        $query->when($filters['brand_id'] ?? null, fn (Builder $builder, int $id) => $builder->where('brand_id', $id));
        $query->when($filters['condition'] ?? null, fn (Builder $builder, string $condition) => $builder->where('condition_status', $condition));
        $query->when($filters['availability'] ?? null, fn (Builder $builder, string $availability) => $builder->where('availability_status', $availability));
        foreach ($selectedSpecs as $attributeId => $value) {
            $query->whereHas('productAttributeValues', fn (Builder $builder) => $builder
                ->where('attribute_id', $attributeId)
                ->where('value', $value));
        }
        $query->whereHas('productPrice', fn (Builder $price) => $price
            ->when(isset($filters['min_price']), fn (Builder $builder) => $builder->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn (Builder $builder) => $builder->where('price', '<=', $filters['max_price'])));

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy(ProductPrice::query()->select('price')->whereColumn('product_prices.product_id', 'products.id')),
            'price_desc' => $query->orderByDesc(ProductPrice::query()->select('price')->whereColumn('product_prices.product_id', 'products.id')),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $products = $query->paginate(12)->withQueryString();
        $offers = $catalog->activeOffersFor($products->getCollection()->pluck('id'));

        return view('public.products.index', [
            'products' => $products,
            'offers' => $offers,
            'categories' => $catalog->activeCategories(),
            'brands' => $catalog->activeBrandsWithProducts(),
            'filterableAttributes' => $filterableAttributes,
            'selectedSpecs' => $selectedSpecs,
            'settings' => $catalog->settings(),
            'filters' => $filters,
        ]);
    }

    public function show(string $slug, Request $request, PublicCatalogService $catalog): View
    {
        $product = $catalog->publishedProductsQuery()->with([
            'category', 'brand', 'images', 'primaryImage', 'productPrice',
            'productAttributeValues.attribute',
        ])->where('slug', $slug)->firstOrFail();

        $sessionHash = hash('sha256', $request->session()->getId());
        $today = now('UTC')->startOfDay();
        $alreadyViewed = ProductView::query()->where('product_id', $product->id)
            ->where('session_hash', $sessionHash)->where('viewed_at', '>=', $today)->exists();
        if (! $alreadyViewed) {
            ProductView::query()->create(['product_id' => $product->id, 'session_hash' => $sessionHash, 'viewed_at' => now('UTC')]);
        }

        $offer = $catalog->activeOffersQuery()->where('product_id', $product->id)->orderByDesc('starts_at')->first();
        $related = $catalog->publishedProductsQuery()->with(['category', 'brand', 'primaryImage', 'productPrice'])
            ->where('category_id', $product->category_id)->whereKeyNot($product->id)
            ->latest('published_at')->limit(4)->get();
        $activeOffers = $catalog->activeOffersFor($related->pluck('id'));
        $structuredData = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->localizedName(),
            'description' => $product->meta_description ?: ($product->localizedShortDescription() ?: $product->localizedDescription()),
            'image' => $product->images->map(fn ($image) => asset('storage/'.$image->image_path))->values()->all(),
            'sku' => $product->sku,
            'mpn' => $product->model,
            'category' => $product->category->localizedName(),
            'brand' => ['@type' => 'Brand', 'name' => $product->brand->name],
            'offers' => [
                '@type' => 'Offer',
                'url' => route('products.show', $product->slug),
                'priceCurrency' => 'USD',
                'price' => $offer?->offer_price ?? $product->productPrice->price,
                'availability' => $this->schemaAvailability($product->availability_status->value),
                'itemCondition' => $this->schemaCondition($product->condition_status->value),
                ...($offer ? [
                    'validFrom' => $offer->starts_at->utc()->toIso8601String(),
                    'validThrough' => $offer->expires_at->utc()->toIso8601String(),
                ] : []),
            ],
        ];

        return view('public.products.show', [
            'product' => $product,
            'offer' => $offer,
            'related' => $related,
            'activeOffers' => $activeOffers,
            'specifications' => $product->productAttributeValues->sortBy(fn ($value) => $value->attribute?->sort_order ?? 0),
            'whatsappUrl' => $catalog->whatsappUrl($product, $offer),
            'structuredData' => $structuredData,
            'settings' => $catalog->settings(),
        ]);
    }

    private function schemaAvailability(string $availability): string
    {
        return match ($availability) {
            'available' => 'https://schema.org/InStock',
            'coming_soon' => 'https://schema.org/PreOrder',
            default => 'https://schema.org/OutOfStock',
        };
    }

    private function schemaCondition(string $condition): string
    {
        return match ($condition) {
            'used' => 'https://schema.org/UsedCondition',
            'refurbished' => 'https://schema.org/RefurbishedCondition',
            default => 'https://schema.org/NewCondition',
        };
    }
}
