<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;
use Database\Seeders\QuotesDemoSeeder;

class User9ItalySeeder extends Seeder
{
    public function run(): void
    {
        $userId = 9;
        $accountId = '01kese8xcgj68xv8fbpf7thgef';

        $user = User::query()->find($userId);
        if (! $user) {
            $this->command?->warn("User id {$userId} not found. Skipping.");
            return;
        }

        $account = Account::query()->find($accountId);
        if (! $account) {
            $account = Account::query()->create([
                'id' => $accountId,
                'name' => 'Account #9',
                'locale' => 'it',
                'currency' => 'EUR',
                'timezone' => 'Europe/Rome',
                'country_code' => 'IT',
                'tax_pack' => 'italy',
                'plan' => 'standard',
                'features' => ['packs' => ['base', 'italy']],
            ]);
        } else {
            $features = is_array($account->features) ? $account->features : [];
            $packs = array_values(array_unique(array_merge($features['packs'] ?? [], ['base', 'italy'])));
            $features['packs'] = $packs;

            $account->fill([
                'locale' => 'it',
                'country_code' => 'IT',
                'tax_pack' => 'italy',
                'features' => $features,
            ]);
            if ($account->isDirty()) {
                $account->save();
            }
        }

        if ($user->account_id !== $account->id) {
            $user->account_id = $account->id;
        }

        $team = $user->team()->first();
        if (! $team || $team->account_id !== $account->id) {
            $team = Team::query()->create([
                'account_id' => $account->id,
                'name' => 'Team #9',
                'is_default' => true,
            ]);
            $user->team_id = $team->id;
        }

        if ($user->isDirty()) {
            $user->save();
        }

        app(SyncAccountRoles::class)($account, $team);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team->id);
        if (! $user->hasRole('owner')) {
            $user->assignRole('owner');
        }
        $permissionRegistrar->setPermissionsTeamId(null);

        // Seed quotes + full data (companies, contacts, products, taxes)
        app(QuotesDemoSeeder::class)->run([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'user_id' => $user->id,
            'quotes' => 8,
            'products' => 6,
            'companies' => 5,
            'contacts' => 5,
        ]);
    }
}
