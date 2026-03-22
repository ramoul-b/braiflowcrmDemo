<?php

namespace Tests\Feature\Teams;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeamMembers403Test extends TestCase
{
    use RefreshDatabase;

    public function test_members_endpoints_forbidden_without_teams_manage(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $actor = User::factory()->for($account)->for($team)->create();
        $member = User::factory()->for($account)->for($team)->create();

        // Seed roles/permissions but do not grant teams.manage
        app(SyncAccountRoles::class)($account, $team);
        Sanctum::actingAs($actor);

        $this->getJson("/api/v1/teams/{$team->id}/members")->assertForbidden();
        $this->postJson("/api/v1/teams/{$team->id}/members", ['user_id' => $member->id])->assertForbidden();
        $this->deleteJson("/api/v1/teams/{$team->id}/members/{$member->id}")->assertForbidden();
    }
}

