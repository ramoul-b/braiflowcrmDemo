<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class GlobalDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1) Ensure the main demo user exists (badr@example.com)
        $email = 'badr@example.com';
        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            $account = Account::query()->firstOrCreate([
                'name' => 'Acme',
            ], [
                'locale' => 'fr',
                'currency' => 'EUR',
                'timezone' => 'Europe/Paris',
                'plan' => 'standard',
                'features' => ['packs' => ['base']],
            ]);

            $team = Team::query()->firstOrCreate([
                'account_id' => $account->id,
                'name' => 'Sales',
            ], ['is_default' => true]);

            $user = User::query()->create([
                'name' => 'Jane Doe',
                'email' => $email,
                'password' => Hash::make('password'),
                'account_id' => $account->id,
                'team_id' => $team->id,
            ]);

            // Ensure roles/permissions & assign owner for this team scope
            app(SyncAccountRoles::class)($account, $team);
            $registrar = app(PermissionRegistrar::class);
            $registrar->setPermissionsTeamId($team->id);
            $user->assignRole('owner');
            $registrar->setPermissionsTeamId(null);
        }

        $account = $user->account()->firstOrFail();
        $team = $user->team()->firstOrCreate([
            'account_id' => $account->id,
            'name' => 'Sales',
        ], ['is_default' => true]);

        // 2) Pipeline "Default" + 7 stages réalistes
        $pipeline = Pipeline::query()->firstOrCreate([
            'account_id' => $account->id,
            'name' => 'Default',
        ], [
            'team_id' => $team->id,
        ]);

        $stageNames = ['New','Contacted','Qualified','Proposal','Negotiation','Won','Lost'];
        if ($pipeline->stages()->count() === 0) {
            foreach ($stageNames as $i => $name) {
                Stage::query()->firstOrCreate([
                    'account_id' => $account->id,
                    'pipeline_id' => $pipeline->id,
                    'name' => $name,
                ], ['position' => $i]);
            }
        }

        $stages = $pipeline->stages()->orderBy('position')->get();

        // 3) Companies réalistes
        $companiesData = [
            ['name' => 'ACME Europe', 'domain' => 'acme-europe.com', 'website' => 'https://acme-europe.com'],
            ['name' => 'Globex France', 'domain' => 'globex.fr', 'website' => 'https://globex.fr'],
            ['name' => 'Initech', 'domain' => 'initech.example', 'website' => 'https://initech.example'],
            ['name' => 'Umbrella Corp', 'domain' => 'umbrella.example', 'website' => 'https://umbrella.example'],
            ['name' => 'Wayne Enterprises', 'domain' => 'wayne-enterprises.example', 'website' => 'https://wayne-enterprises.example'],
            ['name' => 'Stark Industries', 'domain' => 'stark.example', 'website' => 'https://stark.example'],
        ];
        $companies = collect($companiesData)->map(function ($c) use ($account, $team, $user) {
            return Company::query()->firstOrCreate(
                ['account_id' => $account->id, 'domain' => $c['domain']],
                [
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'name' => $c['name'],
                    'website' => $c['website'],
                ]
            );
        });

        // 4) Contacts
        $contacts = collect(range(1, 12))->map(function ($i) use ($account, $team, $user, $companies) {
            $company = $companies->random();
            $first = ['John','Jane','Alice','Bob','Katherine','Bruce','Peter','Natasha','Tony','Diana'][array_rand(['a','b','c','d','e','f','g','h','i','j'])];
            $last = ['Doe','Smith','Wayne','Parker','Romanoff','Stark','Prince','Johnson','Lovelace','Turing'][array_rand(['a','b','c','d','e','f','g','h','i','j'])];
            $email = Str::of($first.'.'.$last.'+'.$i.'@'.$company->domain)->lower()->value();

            $contact = Contact::query()->firstOrCreate(
                ['account_id' => $account->id, 'email' => $email],
                [
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'first_name' => $first,
                    'last_name' => $last,
                    'phone' => '+331'.str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT),
                ]
            );

            $company->contacts()->syncWithoutDetaching([$contact->getKey()]);
            return $contact;
        });

        // 5) Deals réalistes (25 deals répartis sur les colonnes)
        $samples = [
            'Site vitrine', 'Refonte e-commerce', 'Migration CRM', 'Intégration ERP', 'Campagne Marketing',
            'Audit SEO', 'Application mobile', 'Refonte UX', 'Automatisation Sales', 'Support Premium',
        ];

        for ($i = 0; $i < 25; $i++) {
            $company = $companies->random();
            $contact = $contacts->random();
            $stage = $stages->get($i % $stages->count());
            $name = $samples[$i % count($samples)].' — '.$company->name;

            Deal::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'pipeline_id' => $pipeline->id,
                'stage_id' => $stage->id,
                'company_id' => $company->id,
                'contact_id' => $contact->id,
                'name' => $name,
                'status' => 'open',
                'position' => 0,
                'amount' => random_int(2_000, 150_000),
                'currency' => $account->currency ?? 'EUR',
            ]);
        }
    }
}

