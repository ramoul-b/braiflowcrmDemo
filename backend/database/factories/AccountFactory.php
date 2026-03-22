<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Account>
 */
class AccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'locale' => fake()->randomElement(['fr', 'en', 'it']),
            'currency' => fake()->randomElement(['EUR', 'USD', 'GBP']),
            'timezone' => fake()->timezone(),
            'plan' => fake()->randomElement(['standard', 'pro', 'enterprise']),
            'features' => [
                'packs' => fake()->randomElements(['it', 'fr', 'core'], 2),
            ],
        ];
    }
}
