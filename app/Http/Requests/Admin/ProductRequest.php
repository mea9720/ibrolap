<?php

namespace App\Http\Requests\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $categoryId = (int) $this->input('category_id');
        $category = $categoryId > 0 ? Category::query()->with('attributes')->find($categoryId) : null;

        $allowedCategoryIds = Category::query()->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $allowedBrandIds = Brand::query()->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($product !== null) {
            $allowedCategoryIds[] = (int) $product->category_id;
            $allowedBrandIds[] = (int) $product->brand_id;
        }

        $rules = [
            'category_id' => ['required', 'integer', 'exists:categories,id', Rule::in(array_unique($allowedCategoryIds))],
            'brand_id' => ['required', 'integer', 'exists:brands,id', Rule::in(array_unique($allowedBrandIds))],
            'name' => ['required', 'string', 'max:255'],
            'name_tr' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product?->id)],
            'model' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'short_description_tr' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:20000'],
            'description_tr' => ['nullable', 'string', 'max:20000'],
            'condition_status' => ['required', Rule::in(['new', 'used', 'refurbished'])],
            'availability_status' => ['required', Rule::in(['available', 'unavailable', 'coming_soon'])],
            'warranty' => ['nullable', 'string', 'max:255'],
            'warranty_tr' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['required', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'specifications' => ['nullable', 'array'],
            'suppliers_present' => ['nullable', 'boolean'],
            'suppliers' => ['nullable', 'array'],
            'suppliers.*' => ['integer', 'distinct', 'exists:suppliers,id'],
            'supplier_details' => ['nullable', 'array'],
            'supplier_details.*.cost_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'supplier_details.*.notes' => ['nullable', 'string', 'max:500'],
        ];

        if ($product === null) {
            $rules['price'] = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'];
            $rules['reason'] = ['nullable', 'string', 'max:255'];
            $rules['images'] = ['nullable', 'array', 'max:10'];
            $rules['images.*'] = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4000,max_height=4000'];
        }

        foreach ($category?->attributes ?? [] as $attribute) {
            $key = 'specifications.'.$attribute->id;
            $rules[$key] = [$attribute->pivot->is_required ? 'required' : 'nullable', 'string', 'max:10000'];

            if ($attribute->input_type->value === 'number') {
                $rules[$key][] = 'numeric';
            } elseif ($attribute->input_type->value === 'select') {
                $rules[$key][] = Rule::in($attribute->options ?? []);
            } elseif ($attribute->input_type->value === 'boolean') {
                $rules[$key][] = Rule::in(['0', '1', 'true', 'false']);
            }
        }

        return $rules;
    }
}
