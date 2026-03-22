<?php

namespace Tests\Feature\Deals;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PipelineReorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_reorder_stages_updates_positions(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $actor = User::factory()->for($account)->for($team)->create();

        // Sync roles/permissions and assign owner role in team scope
        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $actor->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($actor);

        $pipeline = Pipeline::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'name' => 'Test Pipe',
        ]);
        $a = Stage::query()->create(['account_id' => $account->id, 'pipeline_id' => $pipeline->id, 'name' => 'A', 'position' => 0]);
        $b = Stage::query()->create(['account_id' => $account->id, 'pipeline_id' => $pipeline->id, 'name' => 'B', 'position' => 1]);
        $c = Stage::query()->create(['account_id' => $account->id, 'pipeline_id' => $pipeline->id, 'name' => 'C', 'position' => 2]);

        // Reorder: C, B, A
        $resp = $this->patchJson("/api/v1/pipelines/{$pipeline->id}/stages/reorder", [
            'order' => [$c->id, $b->id, $a->id],
        ]);
        $resp->assertOk();

        $this->assertDatabaseHas('stages', ['id' => $c->id, 'position' => 0]);
        $this->assertDatabaseHas('stages', ['id' => $b->id, 'position' => 1]);
        $this->assertDatabaseHas('stages', ['id' => $a->id, 'position' => 2]);
    }
}

