<?php

namespace App\Policies;

use App\Models\Tax;
use App\Models\User;

class TaxPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('taxes.view');
    }
    public function view(User $user, Tax $tax): bool
    {
        if ($user->account_id !== $tax->account_id) return false;
        return $user->can('taxes.view');
    }
    public function create(User $user): bool
    {
        return $user->can('taxes.create');
    }
    public function update(User $user, Tax $tax): bool
    {
        if ($user->account_id !== $tax->account_id) return false;
        return $user->can('taxes.update');
    }
    public function delete(User $user, Tax $tax): bool
    {
        if ($user->account_id !== $tax->account_id) return false;
        return $user->can('taxes.delete');
    }
}
