<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deal>
 */
class DealFactory extends Factory
{
    protected $model = Deal::class;

    public function definition(): array
    {
        $account = Account::factory();
        $team = Team::factory()->for($account);
        $pipeline = Pipeline::factory()->for($account, 'account');
        $stage = Stage::factory()->for($account, 'account')->for($pipeline);

        return [
            'account_id' => $account,
            'team_id' => $team,
            'owner_id' => null,
            'pipeline_id' => $pipeline,
            'stage_id' => $stage,
            'name' => fake()->catchPhrase(),
            'status' => 'open',
            'position' => 0,
            'amount' => fake()->randomFloat(2, 1000, 100000),
            'currency' => 'EUR',
        ];
    }
}

