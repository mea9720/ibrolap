<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImageOrderRequest;
use App\Http\Requests\Admin\ProductImagesRequest;
use App\Http\Requests\Admin\ReplaceProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class ProductImageController extends Controller
{
    public function store(ProductImagesRequest $request, Product $product, ImageService $images): RedirectResponse
    {
        $data = $request->validated();

        foreach ($data['images'] as $index => $upload) {
            $images->addProductImage($product, $upload, $data['alt_text'] ?? $product->name);
        }

        return back()->with('success', __('admin.images_uploaded'));
    }

    public function replace(ReplaceProductImageRequest $request, Product $product, ProductImage $image, ImageService $images): RedirectResponse
    {
        $data = $request->validated();
        $images->replaceProductImage($product, $image, $data['image'], $data['alt_text'] ?? null);

        return back()->with('success', __('admin.image_replaced'));
    }

    public function primary(Product $product, ProductImage $image, ImageService $images): RedirectResponse
    {
        $this->authorize('update', $product);
        $images->setPrimary($product, $image);

        return back()->with('success', __('admin.primary_image_updated'));
    }

    public function reorder(ProductImageOrderRequest $request, Product $product, ImageService $images): RedirectResponse
    {
        $data = $request->validated();

        try {
            $images->reorder($product, $data['image_ids']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['image_ids' => $exception->getMessage()]);
        }

        return back()->with('success', __('admin.images_reordered'));
    }

    public function destroy(Product $product, ProductImage $image, ImageService $images): RedirectResponse
    {
        $this->authorize('update', $product);
        $images->deleteProductImage($product, $image);

        return back()->with('success', __('admin.image_deleted'));
    }
}
