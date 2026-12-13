<?php

namespace Database\Factories;

use App\Models\PriceHistory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PriceHistory> */
class PriceHistoryFactory extends Factory
{
    protected $model = PriceHistory::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'old_price' => null,
            'new_price' => '999.00',
            'changed_by' => null,
            'reason' => null,
            'created_at' => now(),
        ];
    }
}
