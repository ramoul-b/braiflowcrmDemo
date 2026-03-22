<?php

namespace App\Console\Commands;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\PermissionRegistrar;

class SyncTenantRoles extends Command
{
    protected $signature = 'tenant:sync-roles {--account=} {--user=} {--team=} {--assign-owner} {--all}';

    protected $description = 'Sync roles and permissions for a tenant (account). Provide --account=<ulid> or --user=<id>. Optionally scope to --team=<ulid>.';

    public function handle(SyncAccountRoles $sync, PermissionRegistrar $registrar): int
    {
        $accountId = (string) $this->option('account');
        $userId = (string) $this->option('user');
        $teamId = (string) $this->option('team');

        // Run for all accounts/teams if --all is provided
        if ((bool) $this->option('all') === true) {
            $this->info('Syncing roles/permissions for ALL accounts and ALL teams...');
            foreach (Account::query()->with('teams')->cursor() as $acc) {
                $teams = $acc->teams; // may be empty; run once with null to ensure global roles
                if ($teams->isEmpty()) {
                    $sync($acc, null);
                    continue;
                }
                foreach ($teams as $tm) {
                    $sync($acc, $tm);
                }
            }
            $registrar->forgetCachedPermissions();
            $this->info('Global sync completed.');
            return self::SUCCESS;
        }

        if ($accountId === '' && $userId === '') {
            $this->error('Provide either --account=<ulid> or --user=<id>, or use --all to sync every account/team.');
            return self::FAILURE;
        }

        $user = null;
        if ($userId !== '') {
            $user = User::query()->findOrFail((int) $userId);
            $account = $user->account;
        } else {
            $account = Account::query()->findOrFail($accountId);
        }

        $team = null;
        if ($teamId !== '') {
            $team = Team::query()->where('account_id', $account->id)->findOrFail($teamId);
        }

        $sync($account, $team);
        $registrar->forgetCachedPermissions();

        if ($user && $this->option('assign-owner')) {
            // Optionally ensure the user has owner role in this team context
            $registrar->setPermissionsTeamId($team?->id);
            $user->assignRole('owner');
            $registrar->setPermissionsTeamId(null);
        }

        $this->info(sprintf('Synced roles/permissions for account %s%s.', $account->id, $team ? ' (team '.$team->id.')' : ''));
        return self::SUCCESS;
    }
}
