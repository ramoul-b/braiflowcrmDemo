<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\PermissionRegistrar;

class UsersGrantRoleAllTeams extends Command
{
    protected $signature = 'users:grant-role-all-teams {--user=} {--role=}';
    protected $description = 'Assigne un rôle à un utilisateur sur TOUTES les équipes de son compte';

    public function handle(PermissionRegistrar $registrar): int
    {
        $userId = (string) ($this->option('user') ?? '');
        $roleName = (string) ($this->option('role') ?? '');
        if ($userId === '' || $roleName === '') {
            $this->error('Usage: php artisan users:grant-role-all-teams --user=ID --role=owner');
            return self::FAILURE;
        }

        /** @var User|null $user */
        $user = User::query()->with('account.teams')->find($userId);
        if (! $user) {
            $this->error("User not found: {$userId}");
            return self::FAILURE;
        }

        $teams = $user->account?->teams ?? collect();
        if ($teams->isEmpty()) {
            $this->warn('No teams found for user account; assigning global role (team=null).');
            $registrar->setPermissionsTeamId(null);
            $user->assignRole($roleName);
            $this->info("Assigned {$roleName} globally to user {$user->id}");
            return self::SUCCESS;
        }

        foreach ($teams as $team) {
            /** @var Team $team */
            $registrar->setPermissionsTeamId($team->id);
            $user->assignRole($roleName);
            $this->line("Assigned {$roleName} to user {$user->id} for team {$team->id}");
        }
        $registrar->setPermissionsTeamId(null);

        $this->info('Done.');
        return self::SUCCESS;
    }
}

