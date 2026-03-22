<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\PermissionRegistrar;

class UsersAssignRole extends Command
{
    protected $signature = 'users:assign-role {--user=} {--role=} {--team=}';

    protected $description = 'Assigne un rôle à un utilisateur (optionnellement dans une équipe spécifique)';

    public function handle(PermissionRegistrar $registrar): int
    {
        $userId = (string) ($this->option('user') ?? '');
        $roleName = (string) ($this->option('role') ?? '');
        $teamId = (string) ($this->option('team') ?? '');

        if ($userId === '' || $roleName === '') {
            $this->error('Usage: php artisan users:assign-role --user=ID --role=owner [--team=TEAM_ID]');
            return self::FAILURE;
        }

        $user = User::query()->find($userId);
        if (! $user) {
            $this->error("User not found: {$userId}");
            return self::FAILURE;
        }

        // Scope assignment to the provided team (if any)
        if ($teamId !== '') {
            $registrar->setPermissionsTeamId($teamId);
        }

        $user->assignRole($roleName);

        // Reset registrar team id for safety
        $registrar->setPermissionsTeamId(null);

        $this->info("Assigned role '{$roleName}' to user {$user->id}" . ($teamId !== '' ? " for team {$teamId}" : ''));
        return self::SUCCESS;
    }
}

