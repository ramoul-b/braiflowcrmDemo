<?php

namespace Tests\Feature\Agents;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Agent;
use App\Models\AgentAction;
use App\Models\AgentRun;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Arr;
use Tests\TestCase;

class AgentsApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role, ?Account $account = null): array
    {
        $account = $account ?? Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();
        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole($role);
        $registrar->setPermissionsTeamId(null);
        Sanctum::actingAs($user);
        return [$account, $team, $user];
    }

    public function test_agent_crud_scoped_by_account(): void
    {
        [$accountA, $teamA, $userA] = $this->actingAsRole('owner');
        $create = $this->postJson('/api/v1/agents', [
            'name' => 'Agent A',
            'role' => 'assistant',
            'config_json' => ['actions' => []],
        ]);
        $create->assertCreated();
        $agentAId = $create->json('data.id');

        [$accountB, $teamB, $userB] = $this->actingAsRole('owner');
        $createB = $this->postJson('/api/v1/agents', [
            'name' => 'Agent B',
            'role' => 'assistant',
            'config_json' => ['actions' => []],
        ]);
        $createB->assertCreated();
        $agentBId = $createB->json('data.id');

        Sanctum::actingAs($userA);
        $index = $this->getJson('/api/v1/agents')->assertOk();
        $ids = collect($index->json('data.data'))->pluck('id')->all();
        $this->assertContains($agentAId, $ids);
        $this->assertNotContains($agentBId, $ids);

        $this->getJson("/api/v1/agents/{$agentBId}")->assertForbidden();
    }

    public function test_permissions_enforced_for_manage_and_approvals(): void
    {
        [$account, $team, $analystUser] = $this->actingAsRole('analyst');
        $this->postJson('/api/v1/agents', [
            'name' => 'Nope',
            'role' => 'assistant',
        ])->assertForbidden();

        [$accountOwner, $teamOwner, $ownerUser] = $this->actingAsRole('owner', $account);
        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $accountOwner->id,
            'name' => 'Agent',
            'is_active' => false,
        ]);

        [$accountManager, $teamManager, $salesUser] = $this->actingAsRole('sales_manager', $account);
        $this->patchJson("/api/v1/agents/{$agent->id}", ['name' => 'Denied'])->assertForbidden();

        Sanctum::actingAs($ownerUser);
        $run = AgentRun::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'success',
            'trigger_type' => 'manual',
            'started_at' => now(),
            'ended_at' => now(),
        ]);
        $action = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);

        Sanctum::actingAs($salesUser);
        $this->postJson("/api/v1/agent-actions/{$action->id}/approve")
            ->assertForbidden();
    }

    public function test_approve_reject_state_machine(): void
    {
        [$account] = $this->actingAsRole('owner');
        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Agent',
            'is_active' => false,
        ]);

        $run = AgentRun::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'success',
            'trigger_type' => 'manual',
            'started_at' => now(),
            'ended_at' => now(),
        ]);
        $action = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);

        $this->postJson("/api/v1/agent-actions/{$action->id}/approve")->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'account_id' => $account->id,
            'action' => 'agent.action.approved',
            'subject_id' => $action->id,
        ]);
        $approvedAudit = AuditLog::query()
            ->where('account_id', $account->id)
            ->where('action', 'agent.action.approved')
            ->where('subject_id', $action->id)
            ->latest('created_at')
            ->first();
        $this->assertNotNull($approvedAudit);
        $props = (array) ($approvedAudit->properties ?? []);
        $this->assertSame((string) $run->id, (string) Arr::get($props, 'run_id'));
        $this->assertSame((string) $action->id, (string) Arr::get($props, 'action_id'));
        $this->assertNotNull(Arr::get($props, 'approved_by'));
        $this->assertNotNull(Arr::get($props, 'approved_at'));
        $this->assertNotSame('', (string) Arr::get($props, 'payload_hash', ''));
        $this->postJson("/api/v1/agent-actions/{$action->id}/reject")->assertStatus(422);

        $action2 = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);
        $this->postJson("/api/v1/agent-actions/{$action2->id}/reject")->assertOk();
        $this->postJson("/api/v1/agent-actions/{$action2->id}/approve")->assertStatus(422);
    }

    public function test_execute_requires_approval_and_valid_transition(): void
    {
        [$account] = $this->actingAsRole('owner');
        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Agent',
            'is_active' => false,
        ]);

        $run = AgentRun::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'success',
            'trigger_type' => 'manual',
            'started_at' => now(),
            'ended_at' => now(),
        ]);

        $proposed = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);

        $this->postJson("/api/v1/agent-actions/{$proposed->id}/execute")
            ->assertStatus(422);

        $this->postJson("/api/v1/agent-actions/{$proposed->id}/approve")->assertOk();
        $this->postJson("/api/v1/agent-actions/{$proposed->id}/execute")
            ->assertOk()
            ->assertJsonPath('data.action.status', 'executed')
            ->assertJsonPath('data.idempotent_replay', false);

        $this->assertDatabaseHas('audit_logs', [
            'account_id' => $account->id,
            'action' => 'agent.action.executed',
            'subject_id' => $proposed->id,
        ]);
        $executedAudit = AuditLog::query()
            ->where('account_id', $account->id)
            ->where('action', 'agent.action.executed')
            ->where('subject_id', $proposed->id)
            ->latest('created_at')
            ->first();
        $this->assertNotNull($executedAudit);
        $props = (array) ($executedAudit->properties ?? []);
        $this->assertSame((string) $run->id, (string) Arr::get($props, 'run_id'));
        $this->assertSame((string) $proposed->id, (string) Arr::get($props, 'action_id'));
        $this->assertNotSame('', (string) Arr::get($props, 'payload_hash', ''));
        $this->assertSame('success', (string) Arr::get($props, 'execution_result.status'));

        $this->postJson("/api/v1/agent-actions/{$proposed->id}/execute")
            ->assertOk()
            ->assertJsonPath('data.action.status', 'executed')
            ->assertJsonPath('data.idempotent_replay', true);
        $this->assertDatabaseHas('audit_logs', [
            'account_id' => $account->id,
            'action' => 'agent.action.execute.replayed',
            'subject_id' => $proposed->id,
        ]);

        $rejected = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);
        $this->postJson("/api/v1/agent-actions/{$rejected->id}/reject")->assertOk();
        $this->postJson("/api/v1/agent-actions/{$rejected->id}/execute")
            ->assertStatus(422);
    }

    public function test_test_run_idempotency(): void
    {
        [$account] = $this->actingAsRole('owner');
        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Agent',
            'is_active' => false,
        ]);

        $payload = ['idempotency_key' => 'same-key'];
        $first = $this->postJson("/api/v1/agents/{$agent->id}/test-run", $payload)->assertOk();
        $second = $this->postJson("/api/v1/agents/{$agent->id}/test-run", $payload)->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, AgentRun::query()->where('agent_id', $agent->id)->count());

        $proposedAudit = AuditLog::query()
            ->where('account_id', $account->id)
            ->where('action', 'agent.action.proposed')
            ->latest('created_at')
            ->first();
        $this->assertNotNull($proposedAudit);
        $props = (array) ($proposedAudit->properties ?? []);
        $this->assertSame((string) $agent->id, (string) Arr::get($props, 'agent_id'));
        $this->assertNotSame('', (string) Arr::get($props, 'payload_hash', ''));
    }

    public function test_actions_inbox_is_scoped_and_filterable(): void
    {
        [$accountA, $teamA, $userA] = $this->actingAsRole('owner');
        $agentA = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $accountA->id,
            'name' => 'Alpha Agent',
            'is_active' => true,
        ]);
        $runA = AgentRun::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_id' => $agentA->id,
            'account_id' => $agentA->account_id,
            'status' => 'success',
            'trigger_type' => 'manual',
            'started_at' => now(),
            'ended_at' => now(),
        ]);
        $pendingA = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $runA->id,
            'agent_id' => $agentA->id,
            'account_id' => $agentA->account_id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);
        AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $runA->id,
            'agent_id' => $agentA->id,
            'account_id' => $agentA->account_id,
            'status' => 'approved',
            'action_type' => 'webhook',
            'requires_approval' => true,
        ]);

        [$accountB] = $this->actingAsRole('owner');
        $agentB = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $accountB->id,
            'name' => 'Beta Agent',
            'is_active' => true,
        ]);
        $runB = AgentRun::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_id' => $agentB->id,
            'account_id' => $agentB->account_id,
            'status' => 'success',
            'trigger_type' => 'manual',
            'started_at' => now(),
            'ended_at' => now(),
        ]);
        AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $runB->id,
            'agent_id' => $agentB->id,
            'account_id' => $agentB->account_id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);

        Sanctum::actingAs($userA);

        $defaultIndex = $this->getJson('/api/v1/agent-actions')->assertOk();
        $ids = collect($defaultIndex->json('data.data'))->pluck('id')->all();
        $this->assertContains($pendingA->id, $ids);
        $this->assertCount(1, $ids);

        $approved = $this->getJson('/api/v1/agent-actions?status=approved')->assertOk();
        $this->assertCount(1, $approved->json('data.data'));
        $this->assertSame('approved', $approved->json('data.data.0.status'));

        $searched = $this->getJson('/api/v1/agent-actions?status=proposed&q=alpha')->assertOk();
        $this->assertCount(1, $searched->json('data.data'));
        $this->assertSame($pendingA->id, $searched->json('data.data.0.id'));
        $this->assertNotNull($searched->json('data.data.0.score_json'));
        $this->assertIsInt($searched->json('data.data.0.score_json.score'));
    }

    public function test_logs_and_run_detail_expose_action_and_run_scores(): void
    {
        [$account, $team, $user] = $this->actingAsRole('owner');
        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Score Agent',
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
            'status' => 'executed',
            'action_type' => 'send_email',
            'requires_approval' => true,
            'execution_json' => ['status' => 'success'],
        ]);

        $logs = $this->getJson("/api/v1/agents/{$agent->id}/logs")->assertOk();
        $this->assertIsArray($logs->json('data.data.0.score_json'));
        $this->assertIsInt($logs->json('data.data.0.score_json.score'));
        $this->assertContains($logs->json('data.data.0.score_json.band'), ['excellent', 'good', 'fair', 'poor']);

        $detail = $this->getJson("/api/v1/agents/{$agent->id}/runs/{$run->id}")->assertOk();
        $this->assertIsArray($detail->json('data.actions.0.score_json'));
        $this->assertIsArray($detail->json('data.score_json'));
        $this->assertIsInt($detail->json('data.score_json.score'));
    }

    public function test_cross_tenant_action_approval_blocked(): void
    {
        [$accountA, $teamA, $userA] = $this->actingAsRole('owner');
        $agentA = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $accountA->id,
            'name' => 'Agent A',
            'is_active' => false,
        ]);
        $runA = AgentRun::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_id' => $agentA->id,
            'account_id' => $agentA->account_id,
            'status' => 'success',
            'trigger_type' => 'manual',
            'started_at' => now(),
            'ended_at' => now(),
        ]);
        $actionA = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $runA->id,
            'agent_id' => $agentA->id,
            'account_id' => $agentA->account_id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);

        [$accountB, $teamB, $userB] = $this->actingAsRole('owner');
        $this->postJson("/api/v1/agent-actions/{$actionA->id}/approve")->assertNotFound();
    }
}
