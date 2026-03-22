<?php

namespace Tests\Feature\Leads;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LeadConvertTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_convert_lead_to_contact_and_deal(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->default()->for($account)->create();
        $user = User::factory()->for($account)->for($team)->create(['password' => Hash::make('password')]);

        app(SyncAccountRoles::class)($account, $team);
        $reg = app(PermissionRegistrar::class);
        $reg->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $reg->setPermissionsTeamId(null);
        $this->actingAs($user);

        // pipeline & stage
        $pipeline = Pipeline::query()->create(['account_id' => $account->id, 'team_id' => $team->id, 'name' => 'Default']);
        $stage = Stage::query()->create(['account_id' => $account->id, 'pipeline_id' => $pipeline->id, 'name' => 'New', 'position' => 0]);

        // lead
        $lead = Lead::factory()->for($account)->for($team)->create([
            'name' => 'ACME Opportunity',
            'custom_fields' => ['email' => 'acme@example.test'],
        ]);

        $res = $this->postJson("/api/v1/leads/{$lead->id}/convert");
        $res->assertOk()->assertJsonStructure(['data' => ['contact' => ['id'], 'deal' => ['id']]]);
    }
}

