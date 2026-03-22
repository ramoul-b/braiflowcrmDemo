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

class LeadSortFilterTest extends TestCase
{
    use RefreshDatabase;

    private function actingOwner(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->default()->for($account)->create();
        $user = User::factory()->for($account)->for($team)->create([
            'password' => Hash::make('password'),
        ]);

        app(SyncAccountRoles::class)($account, $team);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $permissionRegistrar->setPermissionsTeamId(null);

        $this->actingAs($user);

        return [$account, $team, $user];
    }

    public function test_sort_and_filter_leads(): void
    {
        [$account, $team, $user] = $this->actingOwner();

        Lead::factory()->for($account)->for($team)->for($user, 'owner')->create(['name' => 'Zeta Deal', 'status' => 'new', 'score' => 30]);
        Lead::factory()->for($account)->for($team)->for($user, 'owner')->create(['name' => 'Alpha Deal', 'status' => 'qualified', 'score' => 90]);
        $otherTeam = Team::factory()->for($account)->create();
        Lead::factory()->for($account)->for($otherTeam)->create(['name' => 'Beta Deal', 'source' => 'outbound', 'status' => 'contacted', 'score' => 60]);

        // q filter on name
        $res = $this->getJson('/api/v1/leads?q=Alpha');
        $res->assertOk()->assertJsonFragment(['name' => 'Alpha Deal'])->assertJsonMissing(['name' => 'Zeta Deal']);

        // status filter (other team)
        $res = $this->getJson('/api/v1/leads?status=contacted&team_id=' . $otherTeam->id);
        $list = $res->json('data.data');
        $this->assertCount(1, $list);
        $this->assertSame('Beta Deal', $list[0]['name']);

        // team filter
        $res = $this->getJson('/api/v1/leads?team_id='.$otherTeam->id);
        $list = $res->json('data.data');
        $this->assertCount(1, $list);
        $this->assertSame('Beta Deal', $list[0]['name']);

        // sort by name asc across all teams
        $res = $this->getJson('/api/v1/leads?sort=name&all_teams=true');
        $names = array_column($res->json('data.data'), 'name');
        $this->assertEquals(['Alpha Deal','Beta Deal','Zeta Deal'], $names);

        // sort by -score then name across all teams
        $res = $this->getJson('/api/v1/leads?sort=-score,name&all_teams=true');
        $names = array_column($res->json('data.data'), 'name');
        $this->assertEquals(['Alpha Deal','Beta Deal','Zeta Deal'], $names);
    }
}
