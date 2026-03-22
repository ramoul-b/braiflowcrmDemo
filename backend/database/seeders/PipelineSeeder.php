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

class PipelineSeeder extends Seeder
{
    public function run(): void
    {
        // If a target user is specified via env, seed only for that user (account/team/owner)
        $userId = env('SEED_DEALS_USER_ID');
        $userEmail = env('SEED_DEALS_USER_EMAIL');

        if ($userId || $userEmail) {
            /** @var \App\Models\User|null $user */
            $user = null;
            if ($userId) {
                $user = \App\Models\User::query()->find($userId);
            } elseif ($userEmail) {
                $user = \App\Models\User::query()->where('email', $userEmail)->first();
            }

            if ($user) {
                $this->seedForUser($user);
                return;
            }
        }

        // Otherwise, create a default pipeline per account (attached to default team when available)
        $stages = [
            ['name' => 'New', 'position' => 1],
            ['name' => 'Qualified', 'position' => 2],
            ['name' => 'Negotiation', 'position' => 3],
            ['name' => 'Won', 'position' => 4],
            ['name' => 'Lost', 'position' => 5],
        ];

        Account::query()->with('teams')->get()->each(function (Account $account) use ($stages) {
            $team = $account->teams()->where('is_default', true)->first()
                ?: $account->teams()->first()
                ?: Team::query()->create([
                    'account_id' => $account->id,
                    'name' => 'Main',
                    'is_default' => true,
                ]);

            // Pipeline par défaut
            $pipeline = Pipeline::query()->firstOrCreate([
                'account_id' => $account->id,
                'name' => 'Default',
            ], [
                'team_id' => $team->id,
            ]);

            // Stages associés
            if ($pipeline->stages()->count() === 0) {
                $insert = [];
                foreach ($stages as $s) {
                    $insert[] = [
                        'id' => (string) \Illuminate\Support\Str::ulid(),
                        'account_id' => $account->id,
                        'pipeline_id' => $pipeline->id,
                        'name' => $s['name'],
                        'position' => $s['position'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                Stage::query()->insert($insert);
            }

            // Préparer un owner et des entités liées
            $owner = User::query()->where('account_id', $account->id)->where('team_id', $team->id)->first()
                ?: User::query()->where('account_id', $account->id)->first();
            if (! $owner) {
                $owner = User::factory()->for($account)->for($team)->create();
            }

            $company = Company::query()->where('account_id', $account->id)->first()
                ?: Company::query()->create([
                    'account_id' => $account->id,
                    'team_id' => $team->id,
                    'owner_id' => $owner->id,
                    'name' => 'ACME',
                    'domain' => 'acme.local',
                    'website' => 'https://acme.local',
                ]);

            $contact = Contact::query()->where('account_id', $account->id)->first()
                ?: Contact::query()->create([
                    'account_id' => $account->id,
                    'team_id' => $team->id,
                    'owner_id' => $owner->id,
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'email' => 'john.doe+'.\Illuminate\Support\Str::random(4).'@example.test',
                ]);

            $firstStageId = $pipeline->stages()->orderBy('position')->value('id');

            // Deals de test
            $samples = [
                ['name' => 'Nouveau site web pour ACME', 'amount' => 5000],
                ['name' => 'Refonte e-commerce', 'amount' => 12000],
            ];

            foreach ($samples as $s) {
                Deal::query()->firstOrCreate([
                    'account_id' => $account->id,
                    'name' => $s['name'],
                ], [
                    'team_id' => $team->id,
                    'owner_id' => $owner->id,
                    'pipeline_id' => $pipeline->id,
                    'stage_id' => $firstStageId,
                    'company_id' => $company->id,
                    'contact_id' => $contact->id,
                    'status' => 'open',
                    'position' => 0,
                    'amount' => $s['amount'],
                    'currency' => $account->currency ?? 'EUR',
                ]);
            }
        });
    }

    private function seedForUser(\App\Models\User $owner): void
    {
        $account = $owner->account()->firstOrFail();
        $team = $owner->team()->first() ?: Team::query()->create([
            'account_id' => $account->id,
            'name' => 'Main',
            'is_default' => true,
        ]);

        $pipeline = Pipeline::query()->firstOrCreate([
            'account_id' => $account->id,
            'name' => 'Default',
        ], [
            'team_id' => $team->id,
        ]);

        $stages = [
            ['name' => 'New', 'position' => 1],
            ['name' => 'Qualified', 'position' => 2],
            ['name' => 'Negotiation', 'position' => 3],
            ['name' => 'Won', 'position' => 4],
            ['name' => 'Lost', 'position' => 5],
        ];

        if ($pipeline->stages()->count() === 0) {
            $insert = [];
            foreach ($stages as $s) {
                $insert[] = [
                    'id' => (string) \Illuminate\Support\Str::ulid(),
                    'account_id' => $account->id,
                    'pipeline_id' => $pipeline->id,
                    'name' => $s['name'],
                    'position' => $s['position'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            Stage::query()->insert($insert);
        }

        $company = Company::query()->where('account_id', $account->id)->first()
            ?: Company::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $owner->id,
                'name' => 'ACME',
                'domain' => 'acme.local',
                'website' => 'https://acme.local',
            ]);

        $contact = Contact::query()->where('account_id', $account->id)->first()
            ?: Contact::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $owner->id,
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john.doe+'.\Illuminate\Support\Str::random(4).'@example.test',
            ]);

        $firstStageId = $pipeline->stages()->orderBy('position')->value('id');

        foreach ([
            ['name' => 'Nouveau site web pour ACME', 'amount' => 5000],
            ['name' => 'Refonte e-commerce', 'amount' => 12000],
        ] as $s) {
            Deal::query()->firstOrCreate([
                'account_id' => $account->id,
                'name' => $s['name'],
            ], [
                'team_id' => $team->id,
                'owner_id' => $owner->id,
                'pipeline_id' => $pipeline->id,
                'stage_id' => $firstStageId,
                'company_id' => $company->id,
                'contact_id' => $contact->id,
                'status' => 'open',
                'position' => 0,
                'amount' => $s['amount'],
                'currency' => $account->currency ?? 'EUR',
            ]);
        }
    }
}
