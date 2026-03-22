<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Pipeline;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stage>
 */
class StageFactory extends Factory
{
    protected $model = Stage::class;

    public function definition(): array
    {
        $account = Account::factory();
        $pipeline = Pipeline::factory()->for($account, 'account');

        return [
            'account_id' => $account,
            'pipeline_id' => $pipeline,
            'name' => fake()->randomElement(['New','Contacted','Qualified','Proposal','Negotiation','Won','Lost']),
            'position' => fake()->numberBetween(0, 6),
        ];
    }
}

