<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Offer> */
class OfferFactory extends Factory
{
    protected $model = Offer::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'regular_price_snapshot' => '999.00',
            'offer_price' => '799.00',
            'starts_at' => now(),
            'expires_at' => now()->addHours(72),
            'status' => 'scheduled',
            'created_by' => null,
        ];
    }
}
