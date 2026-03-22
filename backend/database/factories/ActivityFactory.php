<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    public function definition(): array
    {
        $account = Account::factory();
        $team = Team::factory()->for($account);

        return [
            'account_id' => $account,
            'team_id' => $team,
            'owner_id' => null,
            'type' => fake()->randomElement(['task','call','email']),
            'subject' => fake()->sentence(3),
            'due_at' => fake()->optional()->dateTimeBetween('+1 day', '+7 days'),
            'notes' => fake()->optional()->sentences(2, true),
        ];
    }
}

