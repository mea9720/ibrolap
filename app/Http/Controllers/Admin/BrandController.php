<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use App\Services\ActivityLogService;
use App\Services\ImageService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Brand::class);

        return view('admin.brands.index', ['brands' => Brand::query()->withCount('products')->orderBy('name')->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('create', Brand::class);

        return view('admin.brands.form', ['brand' => new Brand]);
    }

    public function store(BrandRequest $request, ImageService $images, ActivityLogService $logs): RedirectResponse
    {
        $data = $request->validated();
        $upload = $data['logo'] ?? null;
        unset($data['logo']);
        $data['slug'] = $this->makeSlug(($data['slug'] ?? '') ?: $data['name']);
        $path = $upload ? $images->storeOptimized($upload, 'brands') : null;
        $data['logo'] = $path;

        try {
            $brand = Brand::query()->create($data);
        } catch (\Throwable $exception) {
            $images->delete($path);
            throw $exception;
        }

        $logs->record('brand.created', $brand, 'Brand created.', ['slug' => $brand->slug]);

        return to_route('admin.brands.index')->with('success', __('admin.brand_created'));
    }

    public function edit(Brand $brand): View
    {
        $this->authorize('update', $brand);

        return view('admin.brands.form', compact('brand'));
    }

    public function update(BrandRequest $request, Brand $brand, ImageService $images, ActivityLogService $logs): RedirectResponse
    {
        $data = $request->validated();
        $upload = $data['logo'] ?? null;
        unset($data['logo']);
        $data['slug'] = $this->makeSlug(($data['slug'] ?? '') ?: $data['name'], $brand);
        $oldLogo = $brand->logo;
        $path = $upload ? $images->storeOptimized($upload, 'brands') : null;
        $data['logo'] = $path ?? $oldLogo;

        try {
            $brand->fill($data)->save();
        } catch (\Throwable $exception) {
            $images->delete($path);
            throw $exception;
        }

        if ($upload) {
            $images->delete($oldLogo);
        }

        $logs->record('brand.updated', $brand, 'Brand updated.', ['slug' => $brand->slug]);

        return to_route('admin.brands.index')->with('success', __('admin.brand_updated'));
    }

    public function destroy(Brand $brand, ImageService $images, ActivityLogService $logs): RedirectResponse
    {
        $this->authorize('delete', $brand);

        try {
            $brand->delete();
        } catch (QueryException) {
            return back()->with('error', __('admin.brand_in_use'));
        }

        $images->delete($brand->logo);
        $logs->record('brand.deleted', $brand, 'Brand deleted.');

        return to_route('admin.brands.index')->with('success', __('admin.brand_deleted'));
    }

    private function makeSlug(string $value, ?Brand $except = null): string
    {
        $base = Str::slug($value) ?: 'brand';
        $slug = $base;
        $suffix = 2;

        while (Brand::query()->where('slug', $slug)->when($except, fn ($query) => $query->where('id', '!=', $except->id))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
