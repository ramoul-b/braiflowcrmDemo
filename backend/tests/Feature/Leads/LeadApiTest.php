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

class LeadApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_leads_scoped_to_tenant(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->default()->for($account)->create();

        $user = User::factory()
            ->for($account)
            ->for($team)
            ->create([
                'password' => Hash::make('password'),
            ]);

        app(SyncAccountRoles::class)($account, $team);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $permissionRegistrar->setPermissionsTeamId(null);

        $this->actingAs($user);

        $ownLead = Lead::factory()->for($account)->for($team)->create([
            'name' => 'Own Lead',
        ]);

        $otherAccount = Account::factory()->create();
        $otherTeam = Team::factory()->default()->for($otherAccount)->create();
        Lead::factory()->for($otherAccount)->for($otherTeam)->create([
            'name' => 'Foreign Lead',
        ]);

        $response = $this->getJson('/api/v1/leads');

        $response->assertOk();
        $response->assertJsonFragment(['name' => 'Own Lead']);
        $response->assertJsonMissing(['name' => 'Foreign Lead']);
    }

    public function test_user_can_create_lead(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->default()->for($account)->create();

        $user = User::factory()
            ->for($account)
            ->for($team)
            ->create([
                'password' => Hash::make('password'),
            ]);

        app(SyncAccountRoles::class)($account, $team);
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $permissionRegistrar->setPermissionsTeamId(null);

        $this->actingAs($user);

        $payload = [
            'name' => 'New Opportunity',
            'source' => 'inbound',
            'score' => 72,
            'amount' => 15000,
            'currency' => 'usd',
            'expected_close_date' => now()->addMonth()->toDateString(),
        ];

        $response = $this->postJson('/api/v1/leads', $payload);

        $response->assertCreated()
            ->assertJsonFragment([
                'name' => 'New Opportunity',
                'currency' => 'USD',
            ]);

        $this->assertDatabaseHas('leads', [
            'account_id' => $account->id,
            'name' => 'New Opportunity',
            'currency' => 'USD',
        ]);
    }
}
