<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Contact>
 */
class ContactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $accountFactory = Account::factory();

        return [
            'account_id' => $accountFactory,
            'team_id' => Team::factory()->for($accountFactory, 'account'),
            'owner_id' => null,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'job_title' => fake()->optional()->jobTitle(),
            'locale' => fake()->randomElement(['fr', 'en', 'it']),
            'timezone' => fake()->timezone(),
            'company_id' => null,
            'notes' => fake()->sentences(2, true),
            'custom_fields' => ['priority' => fake()->randomElement(['hot', 'warm', 'cold'])],
        ];
    }
}
