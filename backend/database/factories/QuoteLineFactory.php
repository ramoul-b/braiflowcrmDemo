<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuoteLine>
 */
class QuoteLineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'quote_id' => null, // to be set
            'product_id' => null,
            'description' => fake()->sentence(3),
            'quantity' => fake()->randomFloat(3, 1, 5),
            'unit_price' => fake()->randomFloat(2, 10, 250),
            'discount_type' => 'none',
            'discount_value' => 0,
            'tax_id' => null,
            'tax_rate_cache' => 0,
            'line_total' => 0,
            'position' => 0,
        ];
    }
}

