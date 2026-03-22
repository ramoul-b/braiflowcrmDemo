<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        // Owner bypass within same account
        if ($user->hasRole('owner')) return true;
        return $user->can('teams.manage');
    }

    public function view(User $user, Team $team): bool
    {
        // Owner bypass within same account
        if ($user->hasRole('owner') && $user->account_id === $team->account_id) return true;
        if ($user->account_id !== $team->account_id) return false;
        return $user->can('teams.manage');
    }

    public function create(User $user): bool
    {
        // Owner bypass
        if ($user->hasRole('owner')) return true;
        return $user->can('teams.manage');
    }

    public function update(User $user, Team $team): bool
    {
        // Owner bypass within same account
        if ($user->hasRole('owner') && $user->account_id === $team->account_id) return true;
        if ($user->account_id !== $team->account_id) return false;
        return $user->can('teams.manage');
    }

    public function delete(User $user, Team $team): bool
    {
        // Owner bypass within same account
        if ($user->hasRole('owner') && $user->account_id === $team->account_id) return true;
        if ($user->account_id !== $team->account_id) return false;
        return $user->can('teams.manage');
    }
}
