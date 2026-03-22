<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $account = Account::factory();
        $team = Team::factory()->for($account, 'account');
        return [
            'account_id' => $account,
            'team_id' => $team,
            'owner_id' => User::factory()->for($account)->for($team),
            'sku' => strtoupper(fake()->bothify('SKU-#####')),
            'name' => fake()->words(3, true),
            'unit_price' => fake()->randomFloat(2, 1, 999),
            'currency' => 'EUR',
            'tax_id' => null,
            'active' => true,
            'custom_json' => null,
        ];
    }
}
