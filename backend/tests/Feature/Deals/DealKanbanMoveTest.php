<?php

namespace Tests\Feature\Deals;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DealKanbanMoveTest extends TestCase
{
    use RefreshDatabase;

    private function actingOwner(): array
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

        $pipeline = Pipeline::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'name' => 'Default',
        ]);
        $stage1 = Stage::query()->create([
            'account_id' => $account->id,
            'pipeline_id' => $pipeline->id,
            'name' => 'New',
            'position' => 0,
        ]);
        $stage2 = Stage::query()->create([
            'account_id' => $account->id,
            'pipeline_id' => $pipeline->id,
            'name' => 'Qualified',
            'position' => 1,
        ]);

        return [$account, $team, $user, $pipeline, $stage1, $stage2];
    }

    public function test_move_within_stage_reindexes_positions(): void
    {
        [, $team, $user, $pipeline, $stage1] = $this->actingOwner();

        $a = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage1->id,
            'name' => 'A',
            'position' => 0,
            'amount' => 100,
            'currency' => 'EUR',
        ]);
        $b = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage1->id,
            'name' => 'B',
            'position' => 1,
            'amount' => 200,
            'currency' => 'EUR',
        ]);
        $c = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage1->id,
            'name' => 'C',
            'position' => 2,
            'amount' => 300,
            'currency' => 'EUR',
        ]);

        // Move C to position 0 within stage1
        $this->patchJson("/api/v1/deals/{$c->id}/move", [
            'stage_id' => $stage1->id,
            'position' => 0,
        ])->assertOk();

        // Verify kanban order and positions are contiguous
        $kanban = $this->getJson("/api/v1/pipelines/{$pipeline->id}/kanban")->assertOk();
        $columns = $kanban->json('data');
        $col = collect($columns)->firstWhere('id', $stage1->id);
        $this->assertNotNull($col);
        $names = array_map(fn($d) => $d['name'], $col['deals']);
        $positions = array_map(fn($d) => $d['position'], $col['deals']);
        $this->assertSame(['C','A','B'], $names);
        $this->assertSame([0,1,2], $positions);
    }

    public function test_move_across_stages_inserts_and_reindexes(): void
    {
        [, $team, $user, $pipeline, $stage1, $stage2] = $this->actingOwner();

        $a = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage1->id,
            'name' => 'A',
            'position' => 0,
            'amount' => 100,
            'currency' => 'EUR',
        ]);
        $b = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage1->id,
            'name' => 'B',
            'position' => 1,
            'amount' => 200,
            'currency' => 'EUR',
        ]);

        $x = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage2->id,
            'name' => 'X',
            'position' => 0,
            'amount' => 50,
            'currency' => 'EUR',
        ]);
        $y = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage2->id,
            'name' => 'Y',
            'position' => 1,
            'amount' => 60,
            'currency' => 'EUR',
        ]);

        // Move A from stage1 to stage2 at position 1
        $this->patchJson("/api/v1/deals/{$a->id}/move", [
            'stage_id' => $stage2->id,
            'position' => 1,
        ])->assertOk();

        // Verify kanban columns
        $kanban = $this->getJson("/api/v1/pipelines/{$pipeline->id}/kanban")->assertOk();
        $columns = collect($kanban->json('data'));

        $col1 = $columns->firstWhere('id', $stage1->id);
        $names1 = array_map(fn($d) => $d['name'], $col1['deals']);
        $pos1 = array_map(fn($d) => $d['position'], $col1['deals']);
        $this->assertSame(['B'], $names1);
        $this->assertSame([0], $pos1);

        $col2 = $columns->firstWhere('id', $stage2->id);
        $names2 = array_map(fn($d) => $d['name'], $col2['deals']);
        $pos2 = array_map(fn($d) => $d['position'], $col2['deals']);
        $this->assertSame(['X','A','Y'], $names2);
        $this->assertSame([0,1,2], $pos2);
    }

    public function test_update_stage_change_appends_and_reindexes(): void
    {
        [, $team, $user, $pipeline, $stage1, $stage2] = $this->actingOwner();

        $a = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage1->id,
            'name' => 'A',
            'position' => 0,
            'amount' => 100,
            'currency' => 'EUR',
        ]);
        $b = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage1->id,
            'name' => 'B',
            'position' => 1,
            'amount' => 200,
            'currency' => 'EUR',
        ]);
        $x = Deal::query()->create([
            'account_id' => $team->account_id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage2->id,
            'name' => 'X',
            'position' => 0,
            'amount' => 50,
            'currency' => 'EUR',
        ]);

        // Update deal A to change stage (no explicit position)
        $this->putJson("/api/v1/deals/{$a->id}", [
            'stage_id' => $stage2->id,
            'name' => 'A updated',
        ])->assertOk();

        $kanban = $this->getJson("/api/v1/pipelines/{$pipeline->id}/kanban")->assertOk();
        $columns = collect($kanban->json('data'));

        $col1 = $columns->firstWhere('id', $stage1->id);
        $this->assertSame(['B'], array_map(fn($d) => $d['name'], $col1['deals']));
        $this->assertSame([0], array_map(fn($d) => $d['position'], $col1['deals']));

        $col2 = $columns->firstWhere('id', $stage2->id);
        $this->assertSame(['X','A updated'], array_map(fn($d) => $d['name'], $col2['deals']));
        $this->assertSame([0,1], array_map(fn($d) => $d['position'], $col2['deals']));
    }
}

