<?php

namespace Tests\Feature\Deals;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PipelineCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function actingOwner(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $actor = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $actor->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($actor);

        return [$account, $team, $actor];
    }

    public function test_create_update_delete_pipeline(): void
    {
        [$account, $team] = $this->actingOwner();

        // Create
        $create = $this->postJson('/api/v1/pipelines', [
            'name' => 'Sales',
            'team_id' => $team->id,
        ]);
        $create->assertCreated();
        $pipelineId = $create->json('data.id');
        $this->assertDatabaseHas('pipelines', [ 'id' => $pipelineId, 'account_id' => $account->id, 'team_id' => $team->id, 'name' => 'Sales' ]);

        // Update
        $update = $this->putJson("/api/v1/pipelines/{$pipelineId}", [ 'name' => 'Sales Europe' ]);
        $update->assertOk();
        $this->assertDatabaseHas('pipelines', [ 'id' => $pipelineId, 'name' => 'Sales Europe' ]);

        // Delete
        $delete = $this->deleteJson("/api/v1/pipelines/{$pipelineId}");
        $delete->assertNoContent();
        $this->assertDatabaseMissing('pipelines', [ 'id' => $pipelineId ]);
    }
}

