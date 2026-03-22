<?php

namespace Tests\Feature\Features;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Agent;
use App\Models\AgentAction;
use App\Models\AgentRun;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FeatureFlagsTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsOwnerWithFeatures(array $features): array
    {
        $account = Account::factory()->create(['features' => $features]);
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();
        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $registrar->setPermissionsTeamId(null);
        Sanctum::actingAs($user);

        return [$account, $team, $user];
    }

    public function test_me_returns_feature_flags(): void
    {
        $features = [
            'packs' => ['base'],
            'automations' => false,
            'agents_ai' => true,
            'agents_ai_auto' => false,
        ];
        $this->actingAsOwnerWithFeatures($features);

        $resp = $this->getJson('/api/v1/me')->assertOk();
        $resp->assertJsonPath('data.account.feature_flags.automations', false);
        $resp->assertJsonPath('data.account.feature_flags.agents_ai', true);
        $resp->assertJsonPath('data.account.feature_flags.agents_ai_auto', false);
    }

    public function test_automations_routes_blocked_when_feature_disabled(): void
    {
        $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => false,
            'agents_ai' => true,
            'agents_ai_auto' => true,
        ]);

        $this->getJson('/api/v1/workflows')
            ->assertStatus(403)
            ->assertJsonPath('feature', 'automations');
    }

    public function test_agents_routes_blocked_when_feature_disabled(): void
    {
        $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => false,
            'agents_ai_auto' => true,
        ]);

        $this->getJson('/api/v1/agents')
            ->assertStatus(403)
            ->assertJsonPath('feature', 'agents_ai');

        $this->postJson('/api/v1/ai/summaries', ['input' => 'hello'])
            ->assertStatus(403)
            ->assertJsonPath('feature', 'agents_ai');
    }

    public function test_agents_auto_execute_blocked_when_auto_feature_disabled(): void
    {
        [$account, $team, $user] = $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => true,
            'agents_ai_auto' => false,
        ]);

        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Flag Agent',
            'is_active' => true,
        ]);
        $run = AgentRun::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_id' => $agent->id,
            'account_id' => $account->id,
            'status' => 'success',
            'trigger_type' => 'manual',
            'started_at' => now()->subMinute(),
            'ended_at' => now(),
            'created_by' => $user->id,
        ]);
        $action = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $account->id,
            'status' => 'approved',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);

        $this->postJson("/api/v1/agent-actions/{$action->id}/execute")
            ->assertStatus(403)
            ->assertJsonPath('feature', 'agents_ai_auto');
    }
}

