<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\PublicCatalogService;
use App\Services\WhatsAppUrlService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(PublicCatalogService $catalog): View
    {
        $relations = ['category', 'brand', 'primaryImage', 'productPrice'];
        $offers = $catalog->activeOffersQuery()
            ->with(['product.category', 'product.brand', 'product.primaryImage', 'product.images', 'product.productPrice', 'product.productAttributeValues.attribute'])
            ->orderBy('expires_at')
            ->limit(4)
            ->get();

        $featured = $catalog->homeProducts('featured', fn () => $catalog->publishedProductsQuery()
            ->where('is_featured', true)->latest('published_at')->limit(8), $relations);
        $latest = $catalog->homeProducts('latest', fn () => $catalog->publishedProductsQuery()
            ->latest('published_at')->limit(8), $relations);

        $laptops = $catalog->homeProducts('laptops', fn () => $catalog->publishedProductsQuery()
            ->where('is_featured', true)->whereHas('category', fn (Builder $query) => $this->matchCategory($query, ['laptop', 'لابتوب', 'حاسوب محمول']))
            ->latest('published_at')->limit(4), $relations);
        $smartphones = $catalog->homeProducts('smartphones', fn () => $catalog->publishedProductsQuery()
            ->where('is_featured', true)->whereHas('category', fn (Builder $query) => $this->matchCategory($query, ['smartphone', 'mobile', 'phone', 'هاتف', 'جوال']))
            ->latest('published_at')->limit(4), $relations);

        $ids = $featured->concat($latest)->concat($laptops)->concat($smartphones)->pluck('id');
        $activeOffers = $catalog->activeOffersFor($ids);
        $brands = $catalog->activeBrandsWithProducts()->take(12);
        $categories = $catalog->activeCategories();

        return view('public.home', [
            'settings' => $catalog->settings(),
            'offers' => $offers,
            'featured' => $featured,
            'latest' => $latest,
            'laptops' => $laptops,
            'smartphones' => $smartphones,
            'activeOffers' => $activeOffers,
            'brands' => $brands,
            'categories' => $categories,
            'whatsappContactUrl' => app(WhatsAppUrlService::class)->businessContactUrl(),
        ]);
    }

    /** @param Builder<Category> $query
     * @param  list<string>  $terms
     */
    private function matchCategory(Builder $query, array $terms): void
    {
        $query->where(function (Builder $matches) use ($terms): void {
            foreach ($terms as $term) {
                $matches->orWhere('name', 'like', '%'.$term.'%')->orWhere('slug', 'like', '%'.$term.'%');
            }
        });
    }
}
