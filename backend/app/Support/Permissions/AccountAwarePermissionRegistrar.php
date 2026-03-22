<?php

namespace App\Support\Permissions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Spatie\Permission\PermissionRegistrar as BaseRegistrar;

/**
 * Extends Spatie's registrar by constraining permission cache to the current account_id
 * (while preserving team scoping when enabled) so $user->can() aligns with multi-tenant data.
 */
class AccountAwarePermissionRegistrar extends BaseRegistrar
{
    protected string|null $accountId = null;

    /**
     * Set the account id used to scope permission lookup/cache.
     *
     * @param  string|null  $accountId
     */
    public function setPermissionsAccountId(?string $accountId): void
    {
        $this->accountId = $accountId;
    }

    /**
     * Retrieve permissions with account/team/guard scoping and cache them.
     *
     * @param  array{guard_name?: string}  $params
     */
    public function getPermissions(array $params = [], bool $onlyOne = false): EloquentCollection
    {
        $guard = $params['guard_name'] ?? null;
        $teamId = method_exists($this, 'getPermissionsTeamId') ? $this->getPermissionsTeamId() : null;
        $accountId = $this->accountId; // set by middleware per request or manually in CLI

        // Build base query with tenant/team/guard scoping
        $buildQuery = function () use ($params, $guard, $teamId, $accountId) {
            $query = Permission::query();

            if ($accountId !== null) {
                $query->where('account_id', $accountId);
            }

            if ($guard) {
                $query->where('guard_name', $guard);
            }

            if (config('permission.teams')) {
                $teamKey = config('permission.column_names.team_foreign_key', 'team_id');
                if (schemaHasColumn('permissions', $teamKey)) {
                    $query->where(function ($w) use ($teamKey, $teamId) {
                        $w->whereNull($teamKey);
                        if ($teamId !== null && $teamId !== '') {
                            $w->orWhere($teamKey, $teamId);
                        }
                    });
                }
            }

            // Apply any other attribute filters passed in $params
            foreach ($params as $attr => $value) {
                if ($attr === 'guard_name') continue;
                $query->where($attr, $value);
            }

            return $query;
        };

        // If the query is specific (has extra filters) or onlyOne requested, bypass cache.
        $extraFilters = array_diff(array_keys($params), ['guard_name']);
        if ($onlyOne || ! empty($extraFilters)) {
            if ($onlyOne) {
                $one = $buildQuery()->first();
                return new EloquentCollection($one ? [$one] : []);
            }
            return $buildQuery()->get();
        }

        $cacheKey = config('permission.cache.key')
            .'|acc:'.($accountId ?? 'any')
            .'|team:'.($teamId ?? 'null')
            .'|guard:'.($guard ?? 'any');

        $store = config('permission.cache.store');

        return Cache::store($store)->remember($cacheKey, config('permission.cache.expiration_time'), function () use ($buildQuery) {
            return $buildQuery()->get();
        });
    }
}

if (!function_exists('schemaHasColumn')) {
    /**
     * Lightweight helper to guard optional team column on permissions without failing in early boot.
     */
    function schemaHasColumn(string $table, string $column): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasColumn($table, $column);
        } catch (\Throwable) {
            return false;
        }
    }
}
