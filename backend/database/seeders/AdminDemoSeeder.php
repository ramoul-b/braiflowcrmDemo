<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class AdminDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Create account and default team
        $account = Account::query()->firstOrCreate(
            ['name' => 'Admin Corp'],
            ['country_code' => 'FR', 'tax_pack' => 'france']
        );

        /** @var Team $team */
        $team = Team::query()->firstOrCreate(
            ['account_id' => $account->id, 'is_default' => true],
            ['name' => 'Default']
        );

        // Create admin user
        $user = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'account_id' => $account->id,
                'team_id' => $team->id,
                'name' => 'Admin',
                'password' => Hash::make('Password123!'),
                'email_verified_at' => now(),
            ]
        );

        // Seed roles/permissions for the tenant and assign owner/admin
        app(SyncAccountRoles::class)($account, $team);
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        try {
            $user->assignRole('owner');
            // Assign admin too if defined as separate role
            try { $user->assignRole('admin'); } catch (\Throwable $e) { /* ignore if not present */ }
        } finally {
            $registrar->setPermissionsTeamId(null);
        }
    }
}

