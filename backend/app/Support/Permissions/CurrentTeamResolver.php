<?php

namespace App\Support\Permissions;

use Illuminate\Support\Facades\Auth;
use Spatie\Permission\DefaultTeamResolver;

class CurrentTeamResolver extends DefaultTeamResolver
{
    public function getPermissionsTeamId(): int|string|null
    {
        $teamId = parent::getPermissionsTeamId();

        if ($teamId !== null) {
            return $teamId;
        }

        return Auth::user()?->team_id;
    }
}
