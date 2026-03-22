<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class DemoBadrUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'badr@example.com';

        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            $account = Account::query()->create([
                'name' => 'Badr Inc',
                'locale' => 'fr',
                'currency' => 'EUR',
                'timezone' => 'Europe/Paris',
                'plan' => 'standard',
                'features' => ['packs' => ['base']],
            ]);

            $team = Team::query()->create([
                'account_id' => $account->id,
                'name' => 'Équipe Badr',
                'is_default' => true,
            ]);

            $user = User::query()->create([
                'name' => 'Badr Demo',
                'email' => $email,
                'password' => Hash::make('password'),
                'account_id' => $account->id,
                'team_id' => $team->id,
            ]);

            // Ensure roles/permissions exist for this account
            app(SyncAccountRoles::class)($account, $team);

            // Assign owner role within team scope
            $permissionRegistrar = app(PermissionRegistrar::class);
            $permissionRegistrar->setPermissionsTeamId($team->id);
            $user->assignRole('owner');
            $permissionRegistrar->setPermissionsTeamId(null);
        } else {
            $account = $user->account()->firstOrFail();
            $team = $user->team()->first();
            if (! $team) {
                $team = Team::query()->create([
                    'account_id' => $account->id,
                    'name' => 'Équipe principale',
                    'is_default' => true,
                ]);
                $user->update(['team_id' => $team->id]);
            }

            app(SyncAccountRoles::class)($account, $team);
            $permissionRegistrar = app(PermissionRegistrar::class);
            $permissionRegistrar->setPermissionsTeamId($team->id);
            if (! $user->hasRole('owner')) {
                $user->assignRole('owner');
            }
            $permissionRegistrar->setPermissionsTeamId(null);
        }

        // Seed Companies
        $companies = collect([
            ['name' => 'ACME Europe', 'domain' => 'acme-eu.test', 'website' => 'https://acme-eu.test'],
            ['name' => 'Globex France', 'domain' => 'globex-fr.test', 'website' => 'https://globex-fr.test'],
            ['name' => 'Initech', 'domain' => 'initech.test', 'website' => 'https://initech.test'],
        ])->map(function ($data) use ($account, $team, $user) {
            return Company::query()->firstOrCreate(
                ['account_id' => $account->id, 'domain' => $data['domain']],
                [
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'name' => $data['name'],
                    'website' => $data['website'],
                    'custom_fields' => ['segment' => 'demo'],
                ]
            );
        });

        // Seed Contacts
        $contacts = [
            ['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada.demo@acme.test', 'phone' => '+33100000001'],
            ['first_name' => 'Alan', 'last_name' => 'Turing', 'email' => 'alan.demo@globex.test', 'phone' => '+33100000002'],
            ['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace.demo@initech.test', 'phone' => '+33100000003'],
            ['first_name' => 'Linus', 'last_name' => 'Torvalds', 'email' => 'linus.demo@initech.test', 'phone' => '+33100000004'],
            ['first_name' => 'Katherine', 'last_name' => 'Johnson', 'email' => 'katherine.demo@globex.test', 'phone' => '+33100000005'],
        ];
        $contactModels = collect($contacts)->map(function ($c) use ($account, $team, $user) {
            return Contact::query()->firstOrCreate(
                ['account_id' => $account->id, 'email' => $c['email']],
                [
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'first_name' => $c['first_name'],
                    'last_name' => $c['last_name'],
                    'phone' => $c['phone'],
                    'custom_fields' => ['priority' => 'warm'],
                ]
            );
        });

        // Link contacts to companies randomly
        foreach ($contactModels as $cm) {
            $company = $companies->random();
            $company->contacts()->syncWithoutDetaching([$cm->getKey()]);
        }

        // Seed Leads
        $leadNames = ['New Opportunity', 'Renewal Deal', 'Upsell Q4', 'Outbound Prospect', 'Inbound Demo'];
        foreach ($leadNames as $i => $name) {
            Lead::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'name' => $name,
                'status' => ['new', 'contacted', 'qualified'][min($i, 2)],
                'source' => ['inbound', 'outbound'][($i % 2)],
                'score' => 50 + ($i * 5),
                'amount' => 10000 + ($i * 1500),
                'currency' => 'EUR',
                'expected_close_date' => now()->addDays(14 + $i)->toDateString(),
                'custom_fields' => ['note' => 'demo'],
            ]);
        }
    }
}

