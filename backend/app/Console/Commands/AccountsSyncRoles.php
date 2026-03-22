<?php

namespace App\Console\Commands;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use Illuminate\Console\Command;

class AccountsSyncRoles extends Command
{
    protected $signature = 'accounts:sync-roles {--account=} {--team=}';

    protected $description = 'Synchronise les rôles/permissions de tous les comptes (ou d\'un compte), incluant les permissions Sprint 3';

    public function handle(SyncAccountRoles $sync): int
    {
        $accountId = (string) ($this->option('account') ?? '');
        $teamId = (string) ($this->option('team') ?? '');

        if ($accountId !== '') {
            $account = Account::query()->find($accountId);
            if (! $account) {
                $this->error("Account not found: {$accountId}");
                return self::FAILURE;
            }
            $team = $teamId !== '' ? Team::query()->find($teamId) : null;
            $sync($account, $team);
            $this->info("Synced roles/permissions for account {$account->id}" . ($team ? " (team {$team->id})" : ''));
            return self::SUCCESS;
        }

        $this->info('Syncing roles/permissions for all accounts…');
        $count = 0;
        foreach (Account::cursor() as $account) {
            $sync($account, null);
            $count++;
        }
        $this->info("Done. Synced {$count} account(s).");
        return self::SUCCESS;
    }
}

