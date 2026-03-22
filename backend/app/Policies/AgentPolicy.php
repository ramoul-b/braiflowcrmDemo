<?php

namespace App\Policies;

use App\Models\Agent;
use App\Models\User;

class AgentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('agents.view');
    }

    public function view(User $user, Agent $agent): bool
    {
        return $user->account_id === $agent->account_id
            && $user->can('agents.view');
    }

    public function create(User $user): bool
    {
        return $user->can('agents.manage');
    }

    public function update(User $user, Agent $agent): bool
    {
        return $user->account_id === $agent->account_id
            && $user->can('agents.manage');
    }

    public function delete(User $user, Agent $agent): bool
    {
        return $user->account_id === $agent->account_id
            && $user->can('agents.manage');
    }
}
