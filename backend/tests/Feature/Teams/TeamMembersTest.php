<?php

namespace Tests\Feature\Teams;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TeamMembersTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOwner(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $owner = User::factory()->for($account)->for($team)->create();
        $other = User::factory()->for($account)->create(['team_id' => null]);

        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $owner->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($owner);

        return [$team, $owner, $other];
    }

    public function test_add_list_and_remove_member(): void
    {
        [$team, $owner, $other] = $this->makeOwner();

        // Add member
        $resAdd = $this->postJson("/api/v1/teams/{$team->id}/members", ['user_id' => $other->id]);
        $resAdd->assertOk();

        // List members
        $resList = $this->getJson("/api/v1/teams/{$team->id}/members");
        $resList->assertOk();
        $ids = collect($resList->json('data'))->pluck('id')->all();
        $this->assertContains($other->id, $ids);

        // Remove member
        $resDel = $this->deleteJson("/api/v1/teams/{$team->id}/members/{$other->id}");
        $resDel->assertNoContent();

        // Verify removed
        $resList2 = $this->getJson("/api/v1/teams/{$team->id}/members");
        $resList2->assertOk();
        $ids2 = collect($resList2->json('data'))->pluck('id')->all();
        $this->assertNotContains($other->id, $ids2);
    }
}

