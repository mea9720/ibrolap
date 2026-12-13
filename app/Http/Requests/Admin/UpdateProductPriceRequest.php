<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updatePrice', $this->route('product'));
    }

    public function rules(): array
    {
        return [
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
