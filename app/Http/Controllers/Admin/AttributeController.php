<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttributeRequest;
use App\Models\Attribute as CatalogAttribute;
use App\Models\Category;
use App\Services\ActivityLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', CatalogAttribute::class);

        return view('admin.attributes.index', [
            'attributes' => CatalogAttribute::query()->with('categories')->withCount('productAttributeValues')->orderBy('sort_order')->paginate(20),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', CatalogAttribute::class);

        return view('admin.attributes.form', ['attribute' => new CatalogAttribute, 'categories' => Category::query()->orderBy('name')->get()]);
    }

    public function store(AttributeRequest $request, ActivityLogService $logs): RedirectResponse
    {
        $data = $this->attributeData($request->validated());
        $categoryIds = $data['category_ids'];
        $requiredIds = $data['required_ids'];
        unset($data['category_ids'], $data['required_ids']);
        $data['slug'] = $this->makeSlug(($data['slug'] ?? '') ?: $data['name']);
        $attribute = CatalogAttribute::query()->create($data);
        $attribute->categories()->sync($this->categoryPivots($categoryIds, $requiredIds));
        $logs->record('attribute.created', $attribute, 'Product specification created.', ['slug' => $attribute->slug]);

        return to_route('admin.attributes.index')->with('success', __('admin.attribute_created'));
    }

    public function edit(CatalogAttribute $attribute): View
    {
        $this->authorize('update', $attribute);

        return view('admin.attributes.form', [
            'attribute' => $attribute->load('categories'),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(AttributeRequest $request, CatalogAttribute $attribute, ActivityLogService $logs): RedirectResponse
    {
        $data = $this->attributeData($request->validated());
        $categoryIds = $data['category_ids'];
        $requiredIds = $data['required_ids'];
        unset($data['category_ids'], $data['required_ids']);
        $data['slug'] = $this->makeSlug(($data['slug'] ?? '') ?: $data['name'], $attribute);
        $attribute->fill($data)->save();
        $attribute->categories()->sync($this->categoryPivots($categoryIds, $requiredIds));
        $logs->record('attribute.updated', $attribute, 'Product specification updated.', ['slug' => $attribute->slug]);

        return to_route('admin.attributes.index')->with('success', __('admin.attribute_updated'));
    }

    public function destroy(CatalogAttribute $attribute, ActivityLogService $logs): RedirectResponse
    {
        $this->authorize('delete', $attribute);

        try {
            $attribute->delete();
        } catch (QueryException) {
            return back()->with('error', __('admin.attribute_in_use'));
        }

        $logs->record('attribute.deleted', $attribute, 'Product specification deleted.');

        return to_route('admin.attributes.index')->with('success', __('admin.attribute_deleted'));
    }

    /** @param array<string, mixed> $validated @return array<string, mixed> */
    private function attributeData(array $validated): array
    {
        $options = collect(explode(',', (string) ($validated['options'] ?? '')))->map(fn ($option) => trim($option))->filter()->unique()->values()->all();

        return [
            'name' => $validated['name'],
            'name_tr' => $validated['name_tr'] ?? null,
            'slug' => $validated['slug'] ?? null,
            'input_type' => $validated['input_type'],
            'unit' => $validated['unit'] ?? null,
            'options' => $options ?: null,
            'is_filterable' => $validated['is_filterable'],
            'sort_order' => $validated['sort_order'],
            'category_ids' => $validated['categories'] ?? [],
            'required_ids' => $validated['required_categories'] ?? [],
        ];
    }

    /** @param list<int> $categoryIds @param list<int> $requiredIds @return array<int, array{is_required: bool, sort_order: int}> */
    private function categoryPivots(array $categoryIds, array $requiredIds): array
    {
        $required = array_map('intval', $requiredIds);
        $pivots = [];

        foreach ($categoryIds as $index => $categoryId) {
            $pivots[(int) $categoryId] = ['is_required' => in_array((int) $categoryId, $required, true), 'sort_order' => $index];
        }

        return $pivots;
    }

    private function makeSlug(string $value, ?CatalogAttribute $except = null): string
    {
        $base = Str::slug($value) ?: 'specification';
        $slug = $base;
        $suffix = 2;

        while (CatalogAttribute::query()->where('slug', $slug)->when($except, fn ($query) => $query->where('id', '!=', $except->id))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
