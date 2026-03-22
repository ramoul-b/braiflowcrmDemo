<?php

namespace Tests\Feature\Rbac;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RbacFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOwner(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $actor = User::factory()->for($account)->for($team)->create();
        $target = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $actor->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($actor);

        return [$account, $team, $actor, $target];
    }

    public function test_assign_and_revoke_role(): void
    {
        [$account, $team, $actor, $target] = $this->makeOwner();

        // Assign sales_rep role to target in team scope
        $resAssign = $this->postJson("/api/v1/rbac/users/{$target->id}/roles", [
            'role' => 'sales_rep',
            'team_id' => $team->id,
        ]);
        $resAssign->assertOk();

        // Verify role present
        $resRoles = $this->getJson("/api/v1/rbac/users/{$target->id}/roles?team_id={$team->id}");
        $resRoles->assertOk();
        $this->assertContains('sales_rep', $resRoles->json('data'));

        // Revoke role
        $resDel = $this->deleteJson("/api/v1/rbac/users/{$target->id}/roles/sales_rep?team_id={$team->id}");
        $resDel->assertNoContent();

        // Verify role removed
        $resRoles2 = $this->getJson("/api/v1/rbac/users/{$target->id}/roles?team_id={$team->id}");
        $resRoles2->assertOk();
        $this->assertNotContains('sales_rep', $resRoles2->json('data'));
    }

    public function test_create_role_conflict_returns_409(): void
    {
        [$account, $team, $actor, $target] = $this->makeOwner();

        // create a role in team scope
        $create = $this->postJson('/api/v1/rbac/roles', [
            'name' => 'custom_role',
            'team_id' => $team->id,
        ]);
        $create->assertCreated();

        // second create with same name+team should conflict
        $conflict = $this->postJson('/api/v1/rbac/roles', [
            'name' => 'custom_role',
            'team_id' => $team->id,
        ]);
        $conflict->assertStatus(409);
    }

    public function test_duplicate_role_conflict_returns_409(): void
    {
        [$account, $team, $actor, $target] = $this->makeOwner();

        // Ensure source exists
        $src = $this->postJson('/api/v1/rbac/roles', [
            'name' => 'source_role',
            'team_id' => $team->id,
        ]);
        $src->assertCreated();

        // Create destination to force conflict
        $dst = $this->postJson('/api/v1/rbac/roles', [
            'name' => 'dest_role',
            'team_id' => $team->id,
        ]);
        $dst->assertCreated();

        // Try to duplicate into existing destination name
        $dup = $this->postJson('/api/v1/rbac/roles/duplicate', [
            'from_role' => 'source_role',
            'from_team_id' => $team->id,
            'name' => 'dest_role',
            'team_id' => $team->id,
        ]);
        $dup->assertStatus(409);
    }

    public function test_sync_role_permissions_and_delete_role(): void
    {
        [$account, $team, $actor, $target] = $this->makeOwner();

        // Create a role in team scope
        $create = $this->postJson('/api/v1/rbac/roles', [
            'name' => 'ops_role',
            'team_id' => $team->id,
        ]);
        $create->assertCreated();

        // Sync permissions on that role
        $sync = $this->putJson('/api/v1/rbac/roles/ops_role/permissions?team_id='.$team->id, [
            'permissions' => ['reports.view','deals.view'],
        ]);
        $sync->assertOk();
        $this->assertEqualsCanonicalizing(['reports.view','deals.view'], $sync->json('data'));

        // Verify inclusion in roles listing with include_permissions
        $roles = $this->getJson('/api/v1/rbac/roles?team_id='.$team->id.'&include_permissions=1');
        $roles->assertOk();
        $found = collect($roles->json('data') ?? [])->firstWhere('name', 'ops_role');
        $this->assertIsArray($found);
        $this->assertEqualsCanonicalizing(['reports.view','deals.view'], $found['permissions'] ?? []);

        // Delete the role
        $del = $this->deleteJson('/api/v1/rbac/roles/ops_role?team_id='.$team->id);
        $del->assertNoContent();

        // Verify it no longer appears
        $roles2 = $this->getJson('/api/v1/rbac/roles?team_id='.$team->id.'&include_permissions=0');
        $roles2->assertOk();
        $this->assertNull(collect($roles2->json('data') ?? [])->firstWhere('name', 'ops_role'));
    }
}
