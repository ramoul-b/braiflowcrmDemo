<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RbacController extends Controller
{
    public function __construct(private readonly PermissionRegistrar $registrar)
    {
    }

    public function permissions(Request $request): JsonResponse
    {
        $accountId = $request->user()->account_id;
        $items = Permission::query()
            ->where('account_id', $accountId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])
            ->values()
            ->all();

        return ApiService::response([
            'message' => __('messages.rbac.permissions.listed'),
            'data' => $items,
        ]);
    }

    public function roles(Request $request): JsonResponse
    {
        $accountId = $request->user()->account_id;
        $teamId = (string) $request->query('team_id', '');
        $includePerms = (bool) $request->boolean('include_permissions');

        $query = Role::query()->where('account_id', $accountId);
        if ($teamId !== '') {
            $teamKey = config('permission.column_names.team_foreign_key', 'team_id');
            $query->where($teamKey, $teamId);
        }
        if ($includePerms) {
            $query->with(['permissions:id,name']);
        }

        $items = $query->orderBy('name')->get()->map(function (Role $r) use ($includePerms) {
            $role = [
                'id' => $r->id,
                'name' => $r->name,
                'team_id' => $r->{config('permission.column_names.team_foreign_key', 'team_id')},
            ];
            if ($includePerms) {
                $role['permissions'] = $r->permissions->pluck('name')->values()->all();
            }
            return $role;
        })->values()->all();

        return ApiService::response([
            'message' => __('messages.rbac.roles.listed'),
            'data' => $items,
        ]);
    }

    public function userRoles(Request $request, User $user): JsonResponse
    {
        abort_unless($user->account_id === $request->user()->account_id, 404);

        $teamId = (string) $request->query('team_id', '');
        $this->registrar->setPermissionsTeamId($teamId !== '' ? $teamId : null);
        try {
            $roles = $user->getRoleNames()->values()->all();
        } finally {
            $this->registrar->setPermissionsTeamId(null);
        }

        return ApiService::response([
            'message' => __('messages.rbac.user_roles.listed'),
            'data' => $roles,
        ]);
    }

    public function assignRole(Request $request, User $user): JsonResponse
    {
        abort_unless($user->account_id === $request->user()->account_id, 404);
        $data = $request->validate([
            'role' => ['required', 'string'],
            'team_id' => ['nullable', 'string'],
        ]);

        $teamId = (string) ($data['team_id'] ?? '');

        DB::transaction(function () use ($request, $user, $data, $teamId): void {
            $this->registrar->setPermissionsTeamId($teamId !== '' ? $teamId : null);
            try {
                $user->assignRole($data['role']);
            } finally {
                $this->registrar->setPermissionsTeamId(null);
            }

            // Audit
            try {
                /** @var \App\Models\User $actor */
                $actor = $request->user();
                AuditLog::create([
                    'account_id' => $actor->account_id,
                    'team_id' => $teamId !== '' ? $teamId : $actor->team_id,
                    'actor_id' => $actor->id,
                    'module' => 'rbac',
                    'action' => 'assign_role',
                    'target_id' => (string) $user->id,
                    'ip' => $request->ip(),
                    'ua' => (string) $request->userAgent(),
                    'diff_json' => ['role' => $data['role'], 'team_id' => $teamId !== '' ? $teamId : null],
                ]);
            } catch (\Throwable) {
                // ignore
            }
        });

        return ApiService::response([
            'message' => __('messages.rbac.user_roles.assigned'),
        ]);
    }

    public function revokeRole(Request $request, User $user, string $role): \Illuminate\Http\Response
    {
        abort_unless($user->account_id === $request->user()->account_id, 404);
        $teamId = (string) $request->query('team_id', '');

        DB::transaction(function () use ($request, $user, $role, $teamId): void {
            $this->registrar->setPermissionsTeamId($teamId !== '' ? $teamId : null);
            try {
                $user->removeRole($role);
            } finally {
                $this->registrar->setPermissionsTeamId(null);
            }

            // Audit
            try {
                /** @var \App\Models\User $actor */
                $actor = $request->user();
                AuditLog::create([
                    'account_id' => $actor->account_id,
                    'team_id' => $teamId !== '' ? $teamId : $actor->team_id,
                    'actor_id' => $actor->id,
                    'module' => 'rbac',
                    'action' => 'revoke_role',
                    'target_id' => (string) $user->id,
                    'ip' => $request->ip(),
                    'ua' => (string) $request->userAgent(),
                    'diff_json' => ['role' => $role, 'team_id' => $teamId !== '' ? $teamId : null],
                ]);
            } catch (\Throwable) {
                // ignore
            }
        });

        return response()->noContent();
    }

    public function syncRolePermissions(Request $request, string $role): JsonResponse
    {
        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['string'],
            'team_id' => ['nullable', 'string'],
        ]);

        $accountId = $request->user()->account_id;
        $teamId = (string) ($data['team_id'] ?? '');
        $teamKey = config('permission.column_names.team_foreign_key', 'team_id');

        $query = Role::query()->where('account_id', $accountId)->where('name', $role);
        if ($teamId !== '') {
            $query->where($teamKey, $teamId);
        } else {
            $query->whereNull($teamKey);
        }
        /** @var Role $roleModel */
        $roleModel = $query->firstOrFail();

        $names = collect($data['permissions'] ?? [])->filter()->unique()->values()->all();
        $perms = Permission::query()->where('account_id', $accountId)->whereIn('name', $names)->get();

        $roleModel->syncPermissions($perms);
        $roleModel->loadMissing('permissions');

        return ApiService::response([
            'message' => __('messages.rbac.role_permissions.synced'),
            'data' => $roleModel->permissions->pluck('name')->values()->all(),
        ]);
    }

    public function createRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'team_id' => ['nullable', 'string'],
        ]);

        $accountId = $request->user()->account_id;
        $teamKey = config('permission.column_names.team_foreign_key', 'team_id');
        $attrs = [
            'account_id' => $accountId,
            'name' => $data['name'],
            'guard_name' => 'web',
        ];
        if (! empty($data['team_id'])) {
            $attrs[$teamKey] = $data['team_id'];
        }

        // Enforce uniqueness semantics at API level: return 409 if already exists
        $existsQuery = Role::query()->where('account_id', $accountId)->where('name', $data['name'])->where('guard_name', 'web');
        if (! empty($data['team_id'])) {
            $existsQuery->where($teamKey, $data['team_id']);
        } else {
            $existsQuery->whereNull($teamKey);
        }
        if ($existsQuery->exists()) {
            return ApiService::response([
                'message' => __('messages.rbac.roles.exists'),
            ], 409);
        }

        $role = Role::query()->create($attrs);
        $this->registrar->forgetCachedPermissions();

        return ApiService::response([
            'message' => __('messages.rbac.roles.created'),
            'data' => [
                'id' => $role->id,
                'name' => $role->name,
                'team_id' => $role->{$teamKey},
            ],
        ], 201);
    }

    public function deleteRole(Request $request, string $role): \Illuminate\Http\Response
    {
        $accountId = $request->user()->account_id;
        $teamId = (string) $request->query('team_id', '');
        $teamKey = config('permission.column_names.team_foreign_key', 'team_id');

        $query = Role::query()->where('account_id', $accountId)->where('name', $role);
        if ($teamId !== '') {
            $query->where($teamKey, $teamId);
        } else {
            $query->whereNull($teamKey);
        }
        $roleModel = $query->firstOrFail();
        $roleModel->delete();
        $this->registrar->forgetCachedPermissions();

        return response()->noContent();
    }

    public function duplicateRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_role' => ['required', 'string'],
            'from_team_id' => ['nullable', 'string'],
            'name' => ['required', 'string', 'max:120'],
            'team_id' => ['nullable', 'string'],
        ]);

        $accountId = $request->user()->account_id;
        $teamKey = config('permission.column_names.team_foreign_key', 'team_id');

        // Source role
        $src = Role::query()->where('account_id', $accountId)->where('name', $data['from_role']);
        if (! empty($data['from_team_id'])) {
            $src->where($teamKey, $data['from_team_id']);
        } else {
            $src->whereNull($teamKey);
        }
        /** @var Role $srcRole */
        $srcRole = $src->with('permissions')->firstOrFail();

        // Destination role (conflict if already exists)
        $dstAttrs = [
            'account_id' => $accountId,
            'name' => $data['name'],
            'guard_name' => 'web',
        ];
        if (! empty($data['team_id'])) {
            $dstAttrs[$teamKey] = $data['team_id'];
        }
        $conflict = Role::query()->where('account_id', $accountId)->where('name', $data['name'])->where('guard_name', 'web');
        if (! empty($data['team_id'])) {
            $conflict->where($teamKey, $data['team_id']);
        } else {
            $conflict->whereNull($teamKey);
        }
        if ($conflict->exists()) {
            return ApiService::response([
                'message' => __('messages.rbac.roles.exists'),
            ], 409);
        }
        $dstRole = Role::query()->create($dstAttrs);
        $dstRole->syncPermissions($srcRole->permissions);
        $this->registrar->forgetCachedPermissions();

        return ApiService::response([
            'message' => __('messages.rbac.roles.duplicated'),
            'data' => [
                'id' => $dstRole->id,
                'name' => $dstRole->name,
                'team_id' => $dstRole->{$teamKey},
                'permissions' => $dstRole->permissions()->pluck('name')->values()->all(),
            ],
        ]);
    }
}
