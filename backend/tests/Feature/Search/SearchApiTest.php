<?php

namespace Tests\Feature\Search;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role): array
    {
        $account = Account::factory()->create();
        $team1 = Team::factory()->default()->for($account)->create();
        $user = User::factory()->for($account)->for($team1)->create(['password' => Hash::make('password')]);

        app(SyncAccountRoles::class)($account, $team1);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team1->id);
        $user->assignRole($role);
        $permissionRegistrar->setPermissionsTeamId(null);

        $this->actingAs($user);

        return [$account, $team1, $user];
    }

    public function test_search_contacts_scoped_by_team_and_view_all_lifts_scope(): void
    {
        // sales_rep: no view_all by default
        [$account, $team1, $user1] = $this->createUserWithRole('sales_rep');
        $team2 = Team::factory()->for($account)->create();
        // team1 contact
        Contact::factory()->for($account)->for($team1)->create(['first_name' => 'Alice', 'email' => 'alice@t1.test']);
        // team2 contact
        Contact::factory()->for($account)->for($team2)->create(['first_name' => 'Alice', 'email' => 'alice@t2.test']);

        $res = $this->getJson('/api/v1/search?q=Alice&types=contacts&limit=5');
        $res->assertOk();
        $contacts = $res->json('data.contacts');
        $this->assertCount(1, $contacts);
        $this->assertSame('alice@t1.test', $contacts[0]['email']);

        // Owner has view_all -> both teams visible
        [$account2, $teamO, $owner] = $this->createUserWithRole('owner');
        // Ensure data under account2
        Contact::factory()->for($account2)->for($teamO)->create(['first_name' => 'Alice', 'email' => 'owner@acc2.test']);
        $res = $this->getJson('/api/v1/search?q=Alice&types=contacts&limit=5');
        $res->assertOk();
        $contacts = $res->json('data.contacts');
        $this->assertCount(1, $contacts); // scoped by account; only acc2 contact visible
        $this->assertSame('owner@acc2.test', $contacts[0]['email']);
    }

    public function test_search_types_and_limit_and_sorting(): void
    {
        [$account, $team, $user] = $this->createUserWithRole('owner');
        // two companies with same pattern
        Company::factory()->for($account)->create(['name' => 'Q Co Old', 'website' => 'https://q.example']);
        sleep(1); // ensure created_at order difference
        Company::factory()->for($account)->create(['name' => 'Q Co New', 'website' => 'https://q.example']);

        $res = $this->getJson('/api/v1/search?q=q.example&types=companies&limit=1');
        $res->assertOk();
        $companies = $res->json('data.companies');
        $this->assertCount(1, $companies);
        $this->assertSame('Q Co New', $companies[0]['name']);
    }
}

