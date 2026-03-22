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

class ContactSortFilterTest extends TestCase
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

    public function test_sort_by_last_name_and_created_at(): void
    {
        [$account, $team] = $this->actingOwner();

        Contact::factory()->for($account)->for($team)->create(['first_name' => 'Zed', 'last_name' => 'Zimmer', 'email' => 'z@example.com']);
        Contact::factory()->for($account)->for($team)->create(['first_name' => 'Alice', 'last_name' => 'Aardvark', 'email' => 'a@example.com']);
        Contact::factory()->for($account)->for($team)->create(['first_name' => 'Bob', 'last_name' => 'Miller', 'email' => 'b@example.com']);

        $response = $this->getJson('/api/v1/contacts?sort=last_name');
        $response->assertOk();
        $items = $response->json('data.data');
        $this->assertEquals(['Aardvark','Miller','Zimmer'], array_column($items, 'last_name'));

        $response = $this->getJson('/api/v1/contacts?sort=-last_name');
        $items = $response->json('data.data');
        $this->assertEquals(['Zimmer','Miller','Aardvark'], array_column($items, 'last_name'));
    }

    public function test_filter_by_owner_and_team_and_query(): void
    {
        [$account, $team, $user] = $this->actingOwner();

        $otherTeam = Team::factory()->for($account)->create();
        $otherUser = User::factory()->for($account)->for($otherTeam)->create();

        Contact::factory()->for($account)->for($team)->for($user, 'owner')->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com']);
        Contact::factory()->for($account)->for($otherTeam)->for($otherUser, 'owner')->create(['first_name' => 'Alan', 'last_name' => 'Turing', 'email' => 'alan@example.org']);

        $res = $this->getJson('/api/v1/contacts?q=Alan&all_teams=true');
        $res->assertOk()->assertJsonMissing(['email' => 'ada@example.com'])->assertJsonFragment(['email' => 'alan@example.org']);

        $res = $this->getJson('/api/v1/contacts?owner_id='.$user->id);
        $list = $res->json('data.data');
        $this->assertCount(1, $list);
        $this->assertSame('ada@example.com', $list[0]['email']);

        $res = $this->getJson('/api/v1/contacts?team_id='.$otherTeam->id);
        $list = $res->json('data.data');
        $this->assertCount(1, $list);
        $this->assertSame('alan@example.org', $list[0]['email']);
    }
}
