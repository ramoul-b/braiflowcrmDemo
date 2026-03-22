<?php

namespace Tests\Feature\Account;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SwitchTeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_switch_team(): void
    {
        $account = Account::factory()->create();
        $teamA = Team::factory()->for($account)->default()->create();
        $teamB = Team::factory()->for($account)->create();
        $user = User::factory()->for($account)->for($teamA)->create();

        app(SyncAccountRoles::class)($account, $teamA);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($teamA->id);
        $user->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($user);

        $res = $this->patchJson('/api/v1/me/team', ['team_id' => $teamB->id]);
        $res->assertOk();
        $this->assertEquals($teamB->id, $res->json('data.team.id'));
    }
}

