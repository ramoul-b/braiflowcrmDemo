<?php

namespace Tests\Feature\Companies;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CompanyApiTest extends TestCase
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

    public function test_owner_can_crud_and_link_contacts(): void
    {
        [$account] = $this->actingOwner();

        // Create
        $payload = ['name' => 'ACME Corp', 'domain' => 'acme.test'];
        $create = $this->postJson('/api/v1/companies', $payload);
        $create->assertCreated()->assertJsonFragment(['name' => 'ACME Corp']);
        $companyId = $create->json('data.id');
        $this->assertDatabaseHas('companies', ['id' => $companyId, 'account_id' => $account->id]);

        // Update
        $update = $this->putJson("/api/v1/companies/{$companyId}", ['website' => 'https://acme.test']);
        $update->assertOk()->assertJsonFragment(['website' => 'https://acme.test']);

        // Link / Unlink contact
        $contact = Contact::factory()->for($account)->create();
        $link = $this->postJson("/api/v1/companies/{$companyId}/contacts/{$contact->id}");
        $link->assertOk();
        $this->assertDatabaseHas('company_contact', ['company_id' => $companyId, 'contact_id' => $contact->id]);

        $unlink = $this->deleteJson("/api/v1/companies/{$companyId}/contacts/{$contact->id}");
        $unlink->assertOk();
        $this->assertDatabaseMissing('company_contact', ['company_id' => $companyId, 'contact_id' => $contact->id]);

        // Destroy
        $destroy = $this->deleteJson("/api/v1/companies/{$companyId}");
        $destroy->assertNoContent();
        $this->assertDatabaseMissing('companies', ['id' => $companyId]);
    }

    public function test_index_supports_q_and_sort(): void
    {
        [$account] = $this->actingOwner();

        Company::factory()->for($account)->create(['name' => 'Zeta LLC', 'domain' => 'zeta.test']);
        Company::factory()->for($account)->create(['name' => 'Alpha SAS', 'domain' => 'alpha.test']);

        $res = $this->getJson('/api/v1/companies?q=alpha');
        $res->assertOk()->assertJsonFragment(['name' => 'Alpha SAS'])->assertJsonMissing(['name' => 'Zeta LLC']);

        $res = $this->getJson('/api/v1/companies?sort=name');
        $this->assertEquals(['Alpha SAS', 'Zeta LLC'], array_column($res->json('data.data'), 'name'));
    }

    public function test_index_filters_by_owner_and_team(): void
    {
        [$account, $team1, $user1] = $this->actingOwner();

        $team2 = Team::factory()->for($account)->create();
        $user2 = User::factory()->for($account)->for($team2)->create(['password' => Hash::make('password')]);

        // Auth user will auto-fill owner_id/team_id on create (BelongsToAccount)
        $c1 = Company::factory()->for($account)->create(['name' => 'Owner1 Team1 Co']);

        // Switch auth to user2 for second company
        $this->actingAs($user2);
        $c2 = Company::factory()->for($account)->create(['name' => 'Owner2 Team2 Co']);

        // Switch back to owner1 for queries (has permissions)
        $this->actingAs($user1);

        // Filter by owner_id user1
        $res = $this->getJson('/api/v1/companies?owner_id=' . $user1->id);
        $res->assertOk();
        $list = $res->json('data.data');
        $this->assertCount(1, $list);
        $this->assertSame('Owner1 Team1 Co', $list[0]['name']);

        // Filter by team_id team2
        $res = $this->getJson('/api/v1/companies?team_id=' . $team2->id);
        $res->assertOk();
        $list = $res->json('data.data');
        $this->assertCount(1, $list);
        $this->assertSame('Owner2 Team2 Co', $list[0]['name']);
    }

    public function test_companies_default_scoped_by_team_and_all_teams_requires_permission(): void
    {
        [$account, $team1, $user1] = $this->actingOwner();
        $team2 = Team::factory()->for($account)->create();
        // Companies in each team
        Company::factory()->for($account)->create(['name' => 'T1 Inc']);
        // simulate switch to team2 user to auto-fill team_id/owner_id
        $user2 = User::factory()->for($account)->for($team2)->create(['password' => Hash::make('password')]);
        $this->actingAs($user2);
        Company::factory()->for($account)->create(['name' => 'T2 GmbH']);

        // Back to owner (has companies.view_all but default is team-scoped)
        $this->actingAs($user1);
        $res = $this->getJson('/api/v1/companies');
        $res->assertOk()->assertJsonFragment(['name' => 'T1 Inc'])->assertJsonMissing(['name' => 'T2 GmbH']);

        // all_teams=true -> both visible
        $res = $this->getJson('/api/v1/companies?all_teams=true');
        $res->assertOk()->assertJsonFragment(['name' => 'T1 Inc'])->assertJsonFragment(['name' => 'T2 GmbH']);
    }

    public function test_search_includes_website_and_sort_by_domain_then_name(): void
    {
        [$account] = $this->actingOwner();

        Company::factory()->for($account)->create(['name' => 'Z Comp', 'domain' => 'c.test', 'website' => 'https://z.example']);
        Company::factory()->for($account)->create(['name' => 'A Comp', 'domain' => 'b.test', 'website' => 'https://a.example']);
        Company::factory()->for($account)->create(['name' => 'Alpha',  'domain' => 'a.test', 'website' => 'https://site-alpha.test']);

        // q should match website
        $res = $this->getJson('/api/v1/companies?q=site-alpha');
        $res->assertOk()->assertJsonFragment(['name' => 'Alpha'])->assertJsonMissing(['name' => 'Z Comp']);

        // sort by domain then name (asc, asc)
        $res = $this->getJson('/api/v1/companies?sort=domain,name');
        $this->assertEquals(['Alpha', 'A Comp', 'Z Comp'], array_column($res->json('data.data'), 'name'));
    }

    public function test_domain_unique_per_account_on_create_and_update(): void
    {
        [$account, $team, $user] = $this->actingOwner();

        // Seed an existing company with domain under this account
        $existing = Company::factory()->for($account)->create(['name' => 'Existing', 'domain' => 'dup.test']);

        // Create with same domain should 409
        $res = $this->postJson('/api/v1/companies', ['name' => 'Another', 'domain' => 'dup.test']);
        $res->assertStatus(409);
        $res->assertJsonStructure(['errors' => ['conflicts' => []]]);

        // Update to duplicate domain should 409
        $other = Company::factory()->for($account)->create(['name' => 'Other', 'domain' => 'other.test']);
        $res = $this->putJson("/api/v1/companies/{$other->id}", ['domain' => 'dup.test']);
        $res->assertStatus(409);

        // Same domain on different account allowed
        $otherAccount = Account::factory()->create();
        // act as same user (scoped by BelongsToAccount), but direct factory create on other account is allowed in DB
        $created = Company::factory()->for($otherAccount)->create(['name' => 'Foreign', 'domain' => 'dup.test']);
        $this->assertDatabaseHas('companies', ['id' => $created->id, 'account_id' => $otherAccount->id, 'domain' => 'dup.test']);
    }
}
