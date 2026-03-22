<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Pipeline;
use App\Models\Stage;
use Illuminate\Database\Seeder;

class DefaultPipelineSeeder extends Seeder
{
    public function run(): void
    {
        // For each account, ensure a default pipeline with basic stages exists
        $stages = ['New', 'Contacted', 'Qualified', 'Proposal', 'Negotiation', 'Won', 'Lost'];

        Account::query()->with('teams')->get()->each(function (Account $account) use ($stages) {
            $pipeline = Pipeline::query()->firstOrCreate([
                'account_id' => $account->id,
                'name' => 'Default',
            ], [
                'team_id' => optional($account->teams()->where('is_default', true)->first())->id,
            ]);

            foreach ($stages as $i => $name) {
                Stage::query()->firstOrCreate([
                    'account_id' => $account->id,
                    'pipeline_id' => $pipeline->id,
                    'name' => $name,
                ], [
                    'position' => $i,
                ]);
            }
        });
    }
}

