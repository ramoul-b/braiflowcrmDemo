<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $accountFactory = Account::factory();

        return [
            'account_id' => $accountFactory,
            'name' => fake()->company(),
            'domain' => fake()->optional()->domainName(),
            'website' => fake()->optional()->url(),
            'custom_fields' => ['segment' => fake()->randomElement(['SMB','Mid-market','Enterprise'])],
            'notes' => fake()->optional()->sentences(2, true),
        ];
    }
}

