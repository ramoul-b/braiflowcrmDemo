<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tax>
 */
class TaxFactory extends Factory
{
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'name' => 'TVA '.fake()->numberBetween(1, 25).'%',
            'code' => strtoupper(fake()->bothify('TVA##')),
            'rate' => fake()->randomElement([0, 5.5, 10, 20]),
            'active' => true,
        ];
    }
}

