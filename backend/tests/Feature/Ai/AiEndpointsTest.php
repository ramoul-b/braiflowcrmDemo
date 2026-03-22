<?php

namespace Tests\Feature\Ai;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Agent;
use App\Models\AgentAction;
use App\Models\AgentActionApproval;
use App\Models\AgentRun;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role): array
    {
        $account = Account::factory()->create();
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

    public function test_ai_endpoints_require_permission(): void
    {
        $this->actingAsRole('sales_rep');
        $this->postJson('/api/v1/ai/summaries', ['input' => 'Hello'])->assertForbidden();
        $this->postJson('/api/v1/ai/draft-email', ['prompt' => 'Hello'])->assertForbidden();
    }

    public function test_ai_summaries_and_draft_create_audit(): void
    {
        [$account, $team, $user] = $this->actingAsRole('owner');
        Config::set('ai.enabled', false);

        $summary = $this->postJson('/api/v1/ai/summaries', [
            'input' => 'Long text to summarize.',
        ]);
        $summary->assertOk();

        $draft = $this->postJson('/api/v1/ai/draft-email', [
            'prompt' => 'Write a follow-up email.',
        ]);
        $draft->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'account_id' => $account->id,
            'action' => 'ai.summary.requested',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'account_id' => $account->id,
            'action' => 'ai.draft_email.requested',
        ]);
    }

    public function test_admin_ai_usage_requires_roles_manage(): void
    {
        $this->actingAsRole('sales_rep');
        $this->getJson('/api/v1/admin/ai/usage')->assertForbidden();
        $this->getJson('/api/v1/admin/ai/usage/export')->assertForbidden();
    }

    public function test_admin_ai_usage_returns_metrics(): void
    {
        [$account, $team, $user] = $this->actingAsRole('owner');
        Config::set('ai.enabled', false);

        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Ops Agent',
            'is_active' => true,
        ]);
        $run = AgentRun::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_id' => $agent->id,
            'account_id' => $account->id,
            'status' => 'success',
            'trigger_type' => 'manual',
            'cost_tokens' => 120,
            'started_at' => now()->subMinute(),
            'ended_at' => now(),
            'created_by' => $user->id,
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
        AgentActionApproval::query()->create([
            'id' => (string) \Str::ulid(),
            'agent_action_id' => $action->id,
            'account_id' => $account->id,
            'approved_by' => $user->id,
            'decision' => 'approved',
            'decided_at' => now(),
        ]);

        $this->postJson('/api/v1/ai/summaries', [
            'input' => 'Test summary input',
        ])->assertOk();

        $resp = $this->getJson('/api/v1/admin/ai/usage');
        $resp->assertOk();
        $resp->assertJsonStructure([
            'data' => [
                'totals' => ['requests', 'tokens', 'cost_usd', 'avg_duration_ms'],
                'by_action',
                'recent',
                'agents' => ['runs', 'success_runs', 'success_rate', 'approvals_pending', 'approvals_decided', 'cost_tokens', 'top_agents'],
            ],
        ]);
        $resp->assertJsonPath('data.agents.runs', 1);
        $resp->assertJsonPath('data.agents.success_runs', 1);
        $resp->assertJsonPath('data.agents.approvals_pending', 1);
        $resp->assertJsonPath('data.agents.approvals_decided', 1);
        $resp->assertJsonPath('data.agents.cost_tokens', 120);
    }
}
