<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class InvoicesDemoSeeder extends Seeder
{
    /**
     * Ensure the target user has the invoices.* permissions for their team/account.
     * Mirrors the style of other demo seeders (Quotes/Products), focusing on permissions continuity.
     *
     * @param array{account_id?:string|null,team_id?:string|null,user_id?:int|null,direct?:bool|null} $params
     */
    public function run(array $params = []): void
    {
        $account = isset($params['account_id'])
            ? Account::query()->find($params['account_id'])
            : Account::query()->first();
        if (! $account) {
            // No account → nothing to do in this seeder
            return;
        }

        $team = isset($params['team_id'])
            ? Team::query()->whereKey($params['team_id'])->where('account_id', $account->id)->first()
            : ($account->teams()->where('is_default', true)->first() ?? $account->teams()->first());
        if (! $team) {
            // No team → nothing to do
            return;
        }

        $user = isset($params['user_id'])
            ? User::query()->whereKey($params['user_id'])->where('account_id', $account->id)->first()
            : $account->users()->first();
        if (! $user) {
            // No user → nothing to do
            return;
        }

        // 1) Ensure roles/permissions exist for this account/team (includes invoices.*)
        app(SyncAccountRoles::class)($account, $team);

        // 2) Scope operations to the given team and assign a role that carries invoices.*
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);

        if (! $user->hasRole('owner')) {
            $user->assignRole('owner');
        }

        // Optionally grant direct permissions as well (if requested)
        $direct = (bool) ($params['direct'] ?? false);
        if ($direct) {
            $user->givePermissionTo([
                'invoices.view',
                'invoices.view_all',
                'invoices.create',
                'invoices.update',
                'invoices.delete',
                'invoices.send',
                'invoices.export',
            ]);
        }

        // Reset scope and flush cache
        $registrar->setPermissionsTeamId(null);
        $registrar->forgetCachedPermissions();
    }
}

