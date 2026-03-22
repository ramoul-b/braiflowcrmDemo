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

class DealApiTest extends TestCase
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

    public function test_owner_can_create_and_move_deal(): void
    {
        [$account, $team, $user, $pipeline, $stage1, $stage2] = $this->actingOwner();

        // Create
        $create = $this->postJson('/api/v1/deals', [
            'name' => 'Demo Deal',
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage1->id,
            'amount' => 1000,
            'currency' => 'EUR',
        ]);
        $create->assertCreated();
        $dealId = $create->json('data.id');

        // Move stage
        $move = $this->patchJson("/api/v1/deals/{$dealId}/move", [
            'stage_id' => $stage2->id,
            'position' => 0,
        ]);
        $move->assertOk()->assertJsonFragment(['stage_id' => $stage2->id]);

        // List
        $list = $this->getJson('/api/v1/deals?per_page=15');
        $list->assertOk()->assertJsonFragment(['name' => 'Demo Deal']);
    }
}

