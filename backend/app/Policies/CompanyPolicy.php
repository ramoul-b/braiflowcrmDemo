<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        // Owner bypass
        if ($user->hasRole('owner')) return true;
        return $user->can('companies.view') || $user->can('companies.view_all');
    }

    public function view(User $user, Company $company): bool
    {
        // Owner bypass within same account
        if ($user->hasRole('owner') && $user->account_id === $company->account_id) return true;
        if ($user->account_id !== $company->account_id) return false;
        return $user->can('companies.view');
    }

    public function create(User $user): bool
    {
        // Owner bypass
        if ($user->hasRole('owner')) return true;
        return $user->can('companies.create');
    }

    public function update(User $user, Company $company): bool
    {
        // Owner bypass within same account
        if ($user->hasRole('owner') && $user->account_id === $company->account_id) return true;
        if ($user->account_id !== $company->account_id) return false;
        return $user->can('companies.update');
    }

    public function delete(User $user, Company $company): bool
    {
        // Owner bypass within same account
        if ($user->hasRole('owner') && $user->account_id === $company->account_id) return true;
        if ($user->account_id !== $company->account_id) return false;
        return $user->can('companies.delete');
    }
}
