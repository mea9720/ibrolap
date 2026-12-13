<?php

namespace App\Http\Requests\Admin;

use App\Models\Attribute as CatalogAttribute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attribute = $this->route('attribute');

        return $attribute
            ? $this->user()->can('update', $attribute)
            : $this->user()->can('create', CatalogAttribute::class);
    }

    public function rules(): array
    {
        $attribute = $this->route('attribute');

        return [
            'name' => ['required', 'string', 'max:255'],
            'name_tr' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('attributes', 'slug')->ignore($attribute?->id)],
            'input_type' => ['required', Rule::in(['text', 'number', 'select', 'boolean'])],
            'unit' => ['nullable', 'string', 'max:40'],
            'options' => ['nullable', 'string', 'max:2000'],
            'is_filterable' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'distinct', 'exists:categories,id'],
            'required_categories' => ['nullable', 'array'],
            'required_categories.*' => ['integer', 'distinct', 'exists:categories,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $categories = array_map('intval', (array) $this->input('categories', []));
            $requiredCategories = array_map('intval', (array) $this->input('required_categories', []));

            if (array_diff($requiredCategories, $categories) !== []) {
                $validator->errors()->add('required_categories', __('admin.required_category_must_be_selected'));
            }

            if ($this->input('input_type') === 'select') {
                $options = collect(explode(',', (string) $this->input('options')))->map(fn ($option) => trim($option))->filter();

                if ($options->isEmpty()) {
                    $validator->errors()->add('options', __('admin.select_options_required'));
                }
            }
        });
    }
}
