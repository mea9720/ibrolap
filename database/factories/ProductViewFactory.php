<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductView;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductView> */
class ProductViewFactory extends Factory
{
    protected $model = ProductView::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'session_hash' => hash('sha256', fake()->uuid()),
            'viewed_at' => now(),
        ];
    }
}
