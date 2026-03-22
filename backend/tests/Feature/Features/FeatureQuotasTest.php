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

class FeatureQuotasTest extends TestCase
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

    public function test_me_returns_feature_quotas(): void
    {
        $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => true,
            'agents_ai_auto' => true,
            'limits' => [
                'automations' => [
                    'quotas' => [
                        'workflow_run_test' => ['max' => 1, 'decay_seconds' => 60],
                    ],
                ],
            ],
        ]);

        $resp = $this->getJson('/api/v1/me')->assertOk();
        $resp->assertJsonPath('data.account.feature_quotas.automations.quotas.workflow_run_test.max', 1);
    }

    public function test_workflow_run_test_quota_is_enforced(): void
    {
        $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => true,
            'agents_ai_auto' => true,
            'limits' => [
                'automations' => [
                    'quotas' => [
                        'workflow_run_test' => ['max' => 1, 'decay_seconds' => 60],
                    ],
                ],
            ],
        ]);

        $create = $this->postJson('/api/v1/workflows', [
            'name' => 'Quota Workflow',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'definition_json' => ['days' => [0]],
        ])->assertCreated();

        $workflowId = (string) $create->json('data.id');

        $first = $this->postJson("/api/v1/workflows/{$workflowId}/run-test");
        $this->assertNotSame(429, $first->status(), $first->getContent());

        $this->postJson("/api/v1/workflows/{$workflowId}/run-test")
            ->assertStatus(429)
            ->assertJsonPath('feature', 'automations')
            ->assertJsonPath('quota.key', 'workflow_run_test')
            ->assertJsonPath('errors.0.code', 'QUOTA_EXCEEDED');
    }

    public function test_agent_auto_execute_quota_is_enforced(): void
    {
        [$account, $team, $user] = $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => true,
            'agents_ai_auto' => true,
            'limits' => [
                'agents_ai_auto' => [
                    'quotas' => [
                        'agent_action_execute_auto' => ['max' => 1, 'decay_seconds' => 60],
                    ],
                ],
            ],
        ]);

        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Quota Agent',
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

        $first = $this->postJson("/api/v1/agent-actions/{$action->id}/execute");
        $this->assertNotSame(429, $first->status(), $first->getContent());

        $this->postJson("/api/v1/agent-actions/{$action->id}/execute")
            ->assertStatus(429)
            ->assertJsonPath('feature', 'agents_ai_auto')
            ->assertJsonPath('quota.key', 'agent_action_execute_auto')
            ->assertJsonPath('errors.0.code', 'QUOTA_EXCEEDED');
    }

    public function test_agent_auto_execute_blocks_disallowed_action_types(): void
    {
        [$account, $team, $user] = $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => true,
            'agents_ai_auto' => true,
            'limits' => [
                'agents_ai_auto' => [
                    'blocked_action_types' => ['send_email'],
                    'quotas' => [
                        'agent_action_execute_auto' => ['max' => 10, 'decay_seconds' => 60],
                    ],
                ],
            ],
        ]);

        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Blocked Type Agent',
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
            ->assertStatus(422)
            ->assertJsonPath('errors.0.code', 'AUTO_ACTION_BLOCKED');
    }

    public function test_agent_auto_execute_daily_limit_is_enforced(): void
    {
        [$account, $team, $user] = $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => true,
            'agents_ai_auto' => true,
            'limits' => [
                'agents_ai_auto' => [
                    'daily_max_auto_exec' => 1,
                    'quotas' => [
                        'agent_action_execute_auto' => ['max' => 10, 'decay_seconds' => 60],
                    ],
                ],
            ],
        ]);

        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Daily Limit Agent',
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

        $firstAction = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $account->id,
            'status' => 'approved',
            'action_type' => 'create_task',
            'requires_approval' => true,
        ]);
        $secondAction = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $account->id,
            'status' => 'approved',
            'action_type' => 'create_task',
            'requires_approval' => true,
        ]);

        $first = $this->postJson("/api/v1/agent-actions/{$firstAction->id}/execute");
        $this->assertNotSame(429, $first->status(), $first->getContent());

        $this->postJson("/api/v1/agent-actions/{$secondAction->id}/execute")
            ->assertStatus(429)
            ->assertJsonPath('errors.0.code', 'DAILY_LIMIT_EXCEEDED')
            ->assertJsonPath('quota.key', 'daily_max_auto_exec');
    }
}
