<?php

namespace App\Http\Requests\Admin;

use App\Models\Offer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Offer::class);
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'offer_price' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'duration_hours' => ['nullable', 'integer', 'min:1', 'max:87600'],
        ];
    }
}
