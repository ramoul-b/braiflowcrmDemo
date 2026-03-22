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
use Spatie\Permission\PermissionRegistrar;

class DemoUser3Seeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->find(3);
        if (! $user) {
            $this->command?->warn('User id 3 not found. Skipping.');
            return;
        }

        $account = $user->account()->first();
        if (! $account) {
            // Create account/team for the user if missing
            $account = Account::query()->create([
                'name' => 'Account #3',
                'locale' => 'fr',
                'currency' => 'EUR',
                'timezone' => 'Europe/Paris',
                'plan' => 'standard',
                'features' => ['packs' => ['base']],
            ]);
            $user->update(['account_id' => $account->id]);
        }

        $team = $user->team()->first();
        if (! $team) {
            $team = Team::query()->create([
                'account_id' => $account->id,
                'name' => 'Team #3',
                'is_default' => true,
            ]);
            $user->update(['team_id' => $team->id]);
        }

        // Ensure roles & permissions
        app(SyncAccountRoles::class)($account, $team);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team->id);
        if (! $user->hasRole('owner')) {
            $user->assignRole('owner');
        }
        $permissionRegistrar->setPermissionsTeamId(null);

        // Seed a minimal set of demo data
        $company = Company::query()->firstOrCreate(
            ['account_id' => $account->id, 'domain' => 'user3co.test'],
            [
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'name' => 'User3 Company',
                'website' => 'https://user3co.test',
            ]
        );

        $contact = Contact::query()->firstOrCreate(
            ['account_id' => $account->id, 'email' => 'user3.contact@example.test'],
            [
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'first_name' => 'User3',
                'last_name' => 'Contact',
                'phone' => '+33123456780',
            ]
        );
        $company->contacts()->syncWithoutDetaching([$contact->getKey()]);

        Lead::query()->firstOrCreate(
            ['account_id' => $account->id, 'name' => 'Lead #3'],
            [
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'status' => 'new',
                'source' => 'inbound',
                'score' => 70,
                'amount' => 12000,
                'currency' => 'EUR',
                'expected_close_date' => now()->addDays(10)->toDateString(),
            ]
        );
    }
}

