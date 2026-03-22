<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use App\Support\Permissions\AccountAwarePermissionRegistrar;

class SetPermissionsTeamFromUser
{
    public function __construct(private readonly PermissionRegistrar $registrar)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->team_id) {
            $this->registrar->setPermissionsTeamId($user->team_id);
        }
        if ($user && $this->registrar instanceof AccountAwarePermissionRegistrar) {
            $this->registrar->setPermissionsAccountId($user->account_id);
        }

        try {
            return $next($request);
        } finally {
            // Reset to avoid leaking state across requests
            $this->registrar->setPermissionsTeamId(null);
            if ($this->registrar instanceof AccountAwarePermissionRegistrar) {
                $this->registrar->setPermissionsAccountId(null);
            }
        }
    }
}
