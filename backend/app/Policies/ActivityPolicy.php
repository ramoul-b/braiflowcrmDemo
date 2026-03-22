<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('activities.view') || $user->can('activities.view_all');
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->account_id === $activity->account_id && $user->can('activities.view');
    }

    public function create(User $user): bool
    {
        return $user->can('activities.create');
    }

    public function update(User $user, Activity $activity): bool
    {
        if ($user->account_id !== $activity->account_id) return false;
        return $user->can('activities.update');
    }

    public function delete(User $user, Activity $activity): bool
    {
        if ($user->account_id !== $activity->account_id) return false;
        return $user->can('activities.delete');
    }
}
