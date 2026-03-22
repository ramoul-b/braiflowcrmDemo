<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DemoJaneDoeSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'badr@example.com';

        // 1) Create or get the Account "Acme" (fr / EUR)
        $account = Account::query()->firstOrCreate(
            [
                'name' => 'Acme',
            ],
            [
                'locale' => 'fr',
                'currency' => 'EUR',
                'timezone' => config('app.timezone', 'UTC'),
                'plan' => 'standard',
                'features' => ['packs' => ['base']],
            ]
        );

        // 2) Create or get the Team "Sales" for Acme and mark it default
        $team = Team::query()->firstOrCreate(
            [
                'account_id' => $account->id,
                'name' => 'Sales',
            ],
            [
                'is_default' => true,
            ]
        );

        // 3) Create or get the User (Jane Doe) within this account/team
        $user = User::query()->firstOrCreate(
            [
                'account_id' => $account->id,
                'email' => $email,
            ],
            [
                'name' => 'Jane Doe',
                'password' => Hash::make('password'),
                'team_id' => $team->id,
            ]
        );

        // Ensure the user is linked to the Sales team (in case it existed already)
        if ($user->team_id !== $team->id) {
            $user->team_id = $team->id;
            $user->save();
        }

        // 4) Ensure all roles/permissions exist for this account and team
        app(SyncAccountRoles::class)($account, $team);

        // 5) Assign the "owner" role in the context of the Sales team
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        if (! $user->hasRole('owner')) {
            $user->assignRole('owner');
        }
        $registrar->setPermissionsTeamId(null);
    }
}

