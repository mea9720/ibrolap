<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProductPriceRequest;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Services\ProductPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductPriceController extends Controller
{
    public function update(UpdateProductPriceRequest $request, Product $product, ProductPricingService $pricing): RedirectResponse
    {
        $data = $request->validated();

        if (! $product->productPrice()->exists()) {
            throw ValidationException::withMessages(['price' => __('admin.product_price_required')]);
        }

        $pricing->updatePrice($product, $data['price'], $request->user(), $data['reason'] ?? null);

        return to_route('admin.products.edit', $product)->with('success', __('admin.price_updated'));
    }

    public function history(Product $product): View
    {
        $this->authorize('viewPriceHistory', $product);

        $histories = PriceHistory::query()
            ->where('product_id', $product->id)
            ->with('changedBy')
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('admin.products.price-history', compact('product', 'histories'));
    }
}
