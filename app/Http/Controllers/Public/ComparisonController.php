<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\Product;
use App\Services\PublicCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComparisonController extends Controller
{
    private const SESSION_KEY = 'comparison_product_ids';

    public function index(Request $request, PublicCatalogService $catalog): View
    {
        $ids = collect($request->session()->get(self::SESSION_KEY, []))->map(fn ($id) => (int) $id)->unique()->take(4)->values();
        $loaded = $catalog->publishedProductsQuery()->with([
            'category', 'brand', 'primaryImage', 'productPrice', 'productAttributeValues.attribute',
        ])->whereIn('id', $ids)->get()->keyBy('id');

        $products = $ids->map(fn (int $id) => $loaded->get($id))->filter()->values();
        $attributeIds = $products->flatMap(fn (Product $product) => $product->productAttributeValues->pluck('attribute_id'))->unique();
        $attributes = Attribute::query()->whereIn('id', $attributeIds)->orderBy('sort_order')->orderBy('name')->get();
        $offers = $catalog->activeOffersFor($products->pluck('id'));

        return view('public.compare', [
            'products' => $products,
            'attributes' => $attributes,
            'offers' => $offers,
            'whatsappUrls' => $products->mapWithKeys(fn (Product $product) => [$product->id => $catalog->whatsappUrl($product, $offers->get($product->id))]),
            'settings' => $catalog->settings(),
        ]);
    }

    public function add(Request $request, PublicCatalogService $catalog): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer']]);
        $product = $catalog->publishedProductsQuery()->whereKey($data['product_id'])->firstOrFail();
        $ids = collect($request->session()->get(self::SESSION_KEY, []))->map(fn ($id) => (int) $id)->unique()->values();

        if ($ids->contains($product->id)) {
            return back()->with('success', __('store.compare_already_added'));
        }

        if ($ids->count() >= 4) {
            return back()->withErrors(['comparison' => __('store.compare_limit')]);
        }

        $request->session()->put(self::SESSION_KEY, $ids->push($product->id)->all());

        return back()->with('success', __('store.compare_added'));
    }

    public function remove(Request $request): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer']]);
        $ids = collect($request->session()->get(self::SESSION_KEY, []))->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === (int) $data['product_id'])->values();
        $request->session()->put(self::SESSION_KEY, $ids->all());

        return back();
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return to_route('compare.index');
    }
}
