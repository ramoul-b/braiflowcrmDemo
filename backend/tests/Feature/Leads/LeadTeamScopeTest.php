<?php

namespace Tests\Feature\Leads;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Lead;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LeadTeamScopeTest extends TestCase
{
    use RefreshDatabase;

    private function actingWithRole(string $role): array
    {
        $account = Account::factory()->create();
        $team1 = Team::factory()->default()->for($account)->create();
        $team2 = Team::factory()->for($account)->create();
        $user = User::factory()->for($account)->for($team1)->create(['password' => Hash::make('password')]);

        app(SyncAccountRoles::class)($account, $team1);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team1->id);
        $user->assignRole($role);
        $permissionRegistrar->setPermissionsTeamId(null);

        $this->actingAs($user);

        return [$account, $team1, $team2, $user];
    }

    public function test_default_scopes_to_user_team_even_for_owner_and_all_teams_shows_all(): void
    {
        [$account, $team1, $team2, $owner] = $this->actingWithRole('owner');
        Lead::factory()->for($account)->for($team1)->create(['name' => 'L1']);
        Lead::factory()->for($account)->for($team2)->create(['name' => 'L2']);

        // Default: team scoped
        $res = $this->getJson('/api/v1/leads');
        $res->assertOk()->assertJsonFragment(['name' => 'L1'])->assertJsonMissing(['name' => 'L2']);

        // With all_teams=true and permission -> both teams
        $res = $this->getJson('/api/v1/leads?all_teams=true');
        $res->assertOk()->assertJsonFragment(['name' => 'L1'])->assertJsonFragment(['name' => 'L2']);
    }
}

