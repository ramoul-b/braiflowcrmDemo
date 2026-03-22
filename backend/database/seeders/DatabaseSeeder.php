<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $account = Account::create([
            'name' => 'Acme Corp',
            'locale' => 'fr',
            'currency' => 'EUR',
            'timezone' => 'Europe/Paris',
            'plan' => 'standard',
            'features' => ['packs' => ['base']],
        ]);

        $team = Team::create([
            'account_id' => $account->id,
            'name' => 'Général',
            'is_default' => true,
        ]);

        $owner = User::create([
            'name' => 'Owner One',
            'email' => 'owner@example.com',
            'password' => Hash::make('password'),
            'account_id' => $account->id,
            'team_id' => $team->id,
        ]);

        $this->call([
            SectorsSeeder::class,
            RolesSeeder::class,
            DefaultPipelineSeeder::class,
            GlobalDemoSeeder::class,
        ]);

        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team->id);
        $owner->assignRole('owner');
        $permissionRegistrar->setPermissionsTeamId(null);
    }
}
