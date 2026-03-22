<?php

namespace Tests\Feature\Security;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Agent;
use App\Models\AgentAction;
use App\Models\AgentRun;
use App\Models\Team;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkflowAgentRbacScopeTest extends TestCase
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

    public function test_workflows_and_agents_are_tenant_scoped_even_with_all_teams_param(): void
    {
        [$accountA, $teamA, $analystA] = $this->actingAsRole('analyst');
        [$accountB, $teamB, $ownerB] = $this->actingAsRole('owner');

        $workflowA = Workflow::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $accountA->id,
            'team_id' => $teamA->id,
            'name' => 'Workflow A',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'status' => 'active',
            'version' => 1,
            'definition_json' => ['days' => [0]],
        ]);
        $workflowB = Workflow::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $accountB->id,
            'team_id' => $teamB->id,
            'name' => 'Workflow B',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'status' => 'active',
            'version' => 1,
            'definition_json' => ['days' => [0]],
        ]);

        $agentA = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $accountA->id,
            'name' => 'Agent A',
            'is_active' => true,
        ]);
        $agentB = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $accountB->id,
            'name' => 'Agent B',
            'is_active' => true,
        ]);

        Sanctum::actingAs($analystA);

        $workflows = $this->getJson('/api/v1/workflows?all_teams=true')->assertOk();
        $workflowIds = collect((array) $workflows->json('data.data'))->pluck('id')->all();
        $this->assertContains($workflowA->id, $workflowIds);
        $this->assertNotContains($workflowB->id, $workflowIds);

        $agents = $this->getJson('/api/v1/agents?all_teams=true')->assertOk();
        $agentIds = collect((array) $agents->json('data.data'))->pluck('id')->all();
        $this->assertContains($agentA->id, $agentIds);
        $this->assertNotContains($agentB->id, $agentIds);

        $this->getJson("/api/v1/workflows/{$workflowB->id}")->assertForbidden();
        $this->getJson("/api/v1/agents/{$agentB->id}")->assertForbidden();
    }

    public function test_rbac_restricts_workflow_and_agent_management_actions(): void
    {
        [$account, $team, $analyst] = $this->actingAsRole('analyst');

        $workflow = Workflow::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'team_id' => $team->id,
            'name' => 'Workflow Analyst',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'status' => 'active',
            'version' => 1,
            'definition_json' => ['days' => [0]],
        ]);
        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Agent Analyst',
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
            'created_by' => $analyst->id,
        ]);
        $action = AgentAction::query()->create([
            'id' => (string) \Str::ulid(),
            'run_id' => $run->id,
            'agent_id' => $agent->id,
            'account_id' => $account->id,
            'status' => 'proposed',
            'action_type' => 'send_email',
            'requires_approval' => true,
        ]);

        // Analyst can view and simulate runs, but cannot manage.
        $this->getJson('/api/v1/workflows')->assertOk();
        $this->postJson("/api/v1/workflows/{$workflow->id}/run-test", ['mode' => 'simulate'])->assertOk();

        $this->postJson('/api/v1/workflows', [
            'name' => 'Denied Create',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'definition_json' => ['days' => [0]],
        ])->assertForbidden();

        $this->patchJson("/api/v1/workflows/{$workflow->id}", ['name' => 'Denied Update'])->assertForbidden();
        $this->deleteJson("/api/v1/workflows/{$workflow->id}")->assertForbidden();
        $this->postJson("/api/v1/workflows/{$workflow->id}/run-test", ['mode' => 'execute'])->assertForbidden();

        $this->getJson('/api/v1/agents')->assertOk();
        $this->postJson('/api/v1/agents', ['name' => 'Denied Agent'])->assertForbidden();
        $this->postJson("/api/v1/agents/{$agent->id}/test-run")->assertForbidden();
        $this->postJson("/api/v1/agent-actions/{$action->id}/approve")->assertForbidden();
        $this->postJson("/api/v1/agent-actions/{$action->id}/reject")->assertForbidden();
        $this->postJson("/api/v1/agent-actions/{$action->id}/execute")->assertForbidden();
    }
}

