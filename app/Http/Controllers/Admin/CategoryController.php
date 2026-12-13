<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogService;
use App\Services\ImageService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        return view('admin.categories.index', ['categories' => Category::query()->with('parent')->withCount('products')->orderBy('sort_order')->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('admin.categories.form', ['category' => new Category, 'parents' => Category::query()->orderBy('sort_order')->get()]);
    }

    public function store(CategoryRequest $request, ImageService $images, ActivityLogService $logs): RedirectResponse
    {
        $data = $request->validated();

        $upload = $data['image'] ?? null;
        unset($data['image']);
        $data['slug'] = $this->makeSlug(($data['slug'] ?? '') ?: $data['name']);
        $path = $upload ? $images->storeOptimized($upload, 'categories') : null;
        $data['image'] = $path;

        try {
            $category = DB::transaction(fn () => Category::query()->create($data));
        } catch (\Throwable $exception) {
            $images->delete($path);
            throw $exception;
        }

        $logs->record('category.created', $category, 'Category created.', ['slug' => $category->slug]);

        return to_route('admin.categories.index')->with('success', __('admin.category_created'));
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        $excluded = collect([$category->id])->merge($this->descendantIds($category))->all();

        return view('admin.categories.form', [
            'category' => $category,
            'parents' => Category::query()->whereNotIn('id', $excluded)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(CategoryRequest $request, Category $category, ImageService $images, ActivityLogService $logs): RedirectResponse
    {
        $data = $request->validated();

        if (! empty($data['parent_id']) && in_array((int) $data['parent_id'], [$category->id, ...$this->descendantIds($category)], true)) {
            return back()->withErrors(['parent_id' => __('admin.category_cycle')])->withInput();
        }

        $upload = $data['image'] ?? null;
        unset($data['image']);
        $data['slug'] = $this->makeSlug(($data['slug'] ?? '') ?: $data['name'], $category);

        $oldImage = $category->image;
        $path = $upload ? $images->storeOptimized($upload, 'categories') : null;
        $data['image'] = $path ?? $oldImage;

        try {
            DB::transaction(fn () => $category->fill($data)->save());
        } catch (\Throwable $exception) {
            $images->delete($path);
            throw $exception;
        }

        if ($upload) {
            $images->delete($oldImage);
        }

        $logs->record('category.updated', $category, 'Category updated.', ['slug' => $category->slug]);

        return to_route('admin.categories.index')->with('success', __('admin.category_updated'));
    }

    public function destroy(Category $category, ImageService $images, ActivityLogService $logs): RedirectResponse
    {
        $this->authorize('delete', $category);

        if ($category->children()->exists() || $category->products()->exists()) {
            return back()->with('error', __('admin.category_in_use'));
        }

        try {
            $category->delete();
        } catch (QueryException) {
            return back()->with('error', __('admin.category_in_use'));
        }

        $images->delete($category->image);
        $logs->record('category.deleted', $category, 'Category deleted.');

        return to_route('admin.categories.index')->with('success', __('admin.category_deleted'));
    }

    private function makeSlug(string $value, ?Category $except = null): string
    {
        $base = Str::slug($value) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (Category::query()->where('slug', $slug)->when($except, fn ($query) => $query->where('id', '!=', $except->id))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /** @return list<int> */
    private function descendantIds(Category $category): array
    {
        $ids = [];
        $pending = [$category->id];

        while ($pending !== []) {
            $children = Category::query()->whereIn('parent_id', $pending)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $pending = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $pending);
        }

        return $ids;
    }
}
