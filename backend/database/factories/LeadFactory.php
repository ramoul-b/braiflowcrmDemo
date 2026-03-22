<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Lead;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Lead>
 */
class LeadFactory extends Factory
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
            'name' => fake()->company().' Opportunity',
            'status' => fake()->randomElement(Lead::STATUSES),
            'source' => fake()->optional()->randomElement(['inbound', 'outbound', 'referral']),
            'score' => fake()->optional()->numberBetween(0, 100),
            'amount' => fake()->optional()->randomFloat(2, 500, 100000),
            'currency' => 'EUR',
            'expected_close_date' => fake()->optional()->dateTimeBetween('now', '+3 months'),
            'custom_fields' => ['segment' => fake()->randomElement(['SMB', 'Mid-market', 'Enterprise'])],
        ];
    }
}
