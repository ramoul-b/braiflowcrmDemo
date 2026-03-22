<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Pipeline;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pipeline>
 */
class PipelineFactory extends Factory
{
    protected $model = Pipeline::class;

    public function definition(): array
    {
        $account = Account::factory();

        return [
            'account_id' => $account,
            'team_id' => null,
            'name' => 'Default',
        ];
    }
}

