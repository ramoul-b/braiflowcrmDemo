<?php

namespace Tests\Feature\Contacts;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContactTeamScopeTest extends TestCase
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
        Contact::factory()->for($account)->for($team1)->create(['email' => 'team1@example.test']);
        Contact::factory()->for($account)->for($team2)->create(['email' => 'team2@example.test']);

        // Default: team scoped
        $res = $this->getJson('/api/v1/contacts');
        $res->assertOk()->assertJsonFragment(['email' => 'team1@example.test'])->assertJsonMissing(['email' => 'team2@example.test']);

        // With all_teams=true and permission -> both teams
        $res = $this->getJson('/api/v1/contacts?all_teams=true');
        $res->assertOk()->assertJsonFragment(['email' => 'team1@example.test'])->assertJsonFragment(['email' => 'team2@example.test']);
    }
}

