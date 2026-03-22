<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DealsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $defaultStages = ['New', 'Contacted', 'Qualified', 'Proposal', 'Negotiation', 'Won', 'Lost'];

        Account::query()->with(['teams', 'users'])->get()->each(function (Account $account) use ($defaultStages) {
            $team = $account->teams()->where('is_default', true)->first()
                ?: $account->teams()->first()
                ?: Team::query()->create([
                    'account_id' => $account->id,
                    'name' => 'Main',
                    'is_default' => true,
                ]);

            $user = User::query()->where('account_id', $account->id)->where('team_id', $team->id)->first()
                ?: User::query()->where('account_id', $account->id)->first()
                ?: User::factory()->for($account)->for($team)->create([
                    'password' => bcrypt('password'),
                ]);

            $pipeline = Pipeline::query()->firstOrCreate([
                'account_id' => $account->id,
                'name' => 'Default',
            ], [
                'team_id' => $team->id,
            ]);

            // Ensure stages exist
            if ($pipeline->stages()->count() === 0) {
                foreach ($defaultStages as $i => $name) {
                    Stage::query()->firstOrCreate([
                        'account_id' => $account->id,
                        'pipeline_id' => $pipeline->id,
                        'name' => $name,
                    ], [
                        'position' => $i,
                    ]);
                }
            }

            $stages = $pipeline->stages()->orderBy('position')->get();
            $companies = Company::query()->where('account_id', $account->id)->get();
            $contacts = Contact::query()->where('account_id', $account->id)->get();

            // Create 10 demo deals across stages
            for ($i = 1; $i <= 10; $i++) {
                $stage = $stages->get(rand(0, max(0, $stages->count() - 1)));
                $companyId = $companies->isNotEmpty() ? optional($companies->random())->getKey() : null;
                $contactId = $contacts->isNotEmpty() ? optional($contacts->random())->getKey() : null;

                Deal::query()->create([
                    'account_id' => $account->id,
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'pipeline_id' => $pipeline->id,
                    'stage_id' => $stage->id,
                    'company_id' => $companyId,
                    'contact_id' => $contactId,
                    'name' => 'Deal '.Str::upper(Str::random(5)).' — '.$stage->name,
                    'status' => 'open',
                    'position' => 0,
                    'amount' => rand(1_000, 50_000),
                    'currency' => $account->currency ?? 'EUR',
                ]);
            }
        });
    }
}

