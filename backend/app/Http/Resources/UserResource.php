<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\PermissionRegistrar;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['account', 'team:id,name']);
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = method_exists($registrar, 'getPermissionsTeamId')
            ? $registrar->getPermissionsTeamId()
            : null;

        $registrar->setPermissionsTeamId($this->team?->id);

        try {
            $this->resource->unsetRelation('roles');
            $this->resource->load('roles:id,name');
            $roles = $this->roles->pluck('name')->unique()->values()->all();
            $permissions = $this->getAllPermissions()->pluck('name')->unique()->values()->all();
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'account' => [
                'id' => $this->account->id,
                'name' => $this->account->name,
                'locale' => $this->account->locale,
                'currency' => $this->account->currency,
            ],
            'team' => $this->team ? [
                'id' => $this->team->id,
                'name' => $this->team->name,
            ] : null,
            'roles' => $roles,
            'permissions' => $permissions,
        ];
    }
}
