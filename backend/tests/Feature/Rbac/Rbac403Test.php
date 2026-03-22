<?php

namespace Tests\Feature\Rbac;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Rbac403Test extends TestCase
{
    use RefreshDatabase;

    public function test_forbidden_without_roles_manage(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $actor = User::factory()->for($account)->for($team)->create();

        // Seed roles/permissions but do not grant roles.manage
        app(SyncAccountRoles::class)($account, $team);
        Sanctum::actingAs($actor);

        // List endpoints
        $this->getJson('/api/v1/rbac/permissions')->assertForbidden();
        $this->getJson('/api/v1/rbac/roles')->assertForbidden();
        // User roles endpoints
        $this->getJson('/api/v1/rbac/users/'.$actor->id.'/roles')->assertForbidden();
        $this->postJson('/api/v1/rbac/users/'.$actor->id.'/roles', ['role' => 'sales_rep'])->assertForbidden();
        $this->deleteJson('/api/v1/rbac/users/'.$actor->id.'/roles/sales_rep')->assertForbidden();
        // Role management endpoints
        $this->putJson('/api/v1/rbac/roles/some/permissions', ['permissions' => []])->assertForbidden();
        $this->postJson('/api/v1/rbac/roles', ['name' => 'x'])->assertForbidden();
        $this->postJson('/api/v1/rbac/roles/duplicate', ['from_role' => 'a', 'name' => 'b'])->assertForbidden();
        $this->deleteJson('/api/v1/rbac/roles/some')->assertForbidden();
    }
}
