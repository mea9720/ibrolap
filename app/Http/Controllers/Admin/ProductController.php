<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\ActivityLogService;
use App\Services\ImageService;
use App\Services\ProductPublicationService;
use App\Services\ProductService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);
        $products = Product::query()->withTrashed()->with(['brand', 'category', 'productPrice', 'primaryImage', 'suppliers'])
            ->when($request->filled('search'), function (Builder $query) use ($request): void {
                $search = '%'.$request->string('search')->trim().'%';
                $query->where(fn (Builder $inner) => $inner->where('name', 'like', $search)->orWhere('sku', 'like', $search)->orWhere('model', 'like', $search));
            })
            ->when($request->filled('supplier_id'), function (Builder $query) use ($request): void {
                $supplierId = $request->integer('supplier_id');
                $query->whereHas('suppliers', fn (Builder $inner) => $inner->where('suppliers.id', $supplierId));
            })
            ->when($request->input('status') === 'trashed', fn (Builder $query) => $query->onlyTrashed())
            ->when($request->input('status') !== 'trashed', fn (Builder $query) => $query->whereNull('deleted_at'))
            ->when($request->input('status') === 'published', fn (Builder $query) => $query->where('is_published', true))
            ->when($request->input('status') === 'draft', fn (Builder $query) => $query->where('is_published', false))
            ->orderByDesc('created_at')->paginate(20)->withQueryString();

        $suppliers = Supplier::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.index', compact('products', 'suppliers'));
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product(['condition_status' => 'new', 'availability_status' => 'available']),
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'categorySpecifications' => $this->categorySpecifications(),
            'specifications' => collect(),
            'images' => collect(),
            'isCreate' => true,
        ]);
    }

    public function store(ProductRequest $request, ProductService $products, ImageService $images): RedirectResponse
    {
        $data = $request->validated();
        $uploads = $data['images'] ?? [];
        unset($data['images']);
        $data['slug'] = $this->makeSlug(($data['slug'] ?? '') ?: $data['name']);

        $product = DB::transaction(function () use ($products, $images, $data, $uploads, $request): Product {
            $product = $products->create($data, $data['specifications'] ?? [], $request->user());

            if ($uploads !== []) {
                $images->addProductImages($product, $uploads, $product->name);
            }

            return $product;
        });

        return to_route('admin.products.edit', $product)->with('success', __('admin.product_created'));
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);
        $product->load(['images', 'productPrice', 'productAttributeValues', 'suppliers']);
        $linkedSupplierIds = $product->suppliers->pluck('id')->all();
        $category = Category::query()->with('attributes')->find($product->category_id);
        $specifications = $category?->attributes->mapWithKeys(function ($attribute) use ($product) {
            $value = $product->productAttributeValues->firstWhere('attribute_id', $attribute->id)?->value;

            return [$attribute->id => $value];
        }) ?? collect();

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $product->category_id))->orderBy('sort_order')->get(),
            'brands' => Brand::query()->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $product->brand_id))->orderBy('name')->get(),
            'suppliers' => Supplier::query()->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $linkedSupplierIds))->orderBy('name')->get(),
            'categorySpecifications' => $this->categorySpecifications($product->category_id),
            'specifications' => $specifications,
            'images' => $product->images,
            'isCreate' => false,
        ]);
    }

    public function update(ProductRequest $request, Product $product, ProductService $products): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->makeSlug(($data['slug'] ?? '') ?: $data['name'], $product);
        $products->update($product, $data, $data['specifications'] ?? [], $request->user());

        return to_route('admin.products.edit', $product)->with('success', __('admin.product_updated'));
    }

    public function destroy(Product $product, ActivityLogService $logs): RedirectResponse
    {
        $this->authorize('delete', $product);
        $product->delete();
        $logs->record('product.deleted', $product, 'Product moved to trash.', ['sku' => $product->sku]);

        return to_route('admin.products.index')->with('success', __('admin.product_trashed'));
    }

    public function restore(int $product, ActivityLogService $logs): RedirectResponse
    {
        $trashed = Product::withTrashed()->findOrFail($product);
        $this->authorize('restore', $trashed);
        $trashed->restore();
        $logs->record('product.restored', $trashed, 'Product restored from trash.', ['sku' => $trashed->sku]);

        return to_route('admin.products.index', ['status' => 'trashed'])->with('success', __('admin.product_restored'));
    }

    public function publication(Request $request, Product $product, ProductPublicationService $publisher): RedirectResponse
    {
        $this->authorize('publish', $product);
        $validated = $request->validate(['is_published' => ['required', 'boolean']]);
        $publisher->setPublished($product, (bool) $validated['is_published'], $request->user());

        return back()->with('success', __('admin.publication_updated'));
    }

    private function makeSlug(string $value, ?Product $except = null): string
    {
        $base = Str::slug($value) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::withTrashed()->where('slug', $slug)->when($except, fn ($query) => $query->where('id', '!=', $except->id))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** @return array<int, list<array{id: int, name: string, type: string, unit: ?string, options: list<string>, required: bool}>> */
    private function categorySpecifications(?int $includeInactiveCategoryId = null): array
    {
        return Category::query()->with('attributes')->where(fn ($query) => $query->where('is_active', true)->when($includeInactiveCategoryId, fn ($nested) => $nested->orWhere('id', $includeInactiveCategoryId)))->get()->mapWithKeys(function (Category $category): array {
            return [$category->id => $category->attributes->map(fn ($attribute): array => [
                'id' => $attribute->id,
                'name' => $attribute->name,
                'type' => $attribute->input_type->value,
                'unit' => $attribute->unit,
                'options' => $attribute->options ?? [],
                'required' => (bool) $attribute->pivot->is_required,
            ])->values()->all()];
        })->all();
    }
}
