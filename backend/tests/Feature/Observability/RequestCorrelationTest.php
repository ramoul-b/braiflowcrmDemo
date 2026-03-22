<?php

namespace Tests\Feature\Observability;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Agent;
use App\Models\AgentAction;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RequestCorrelationTest extends TestCase
{
    use RefreshDatabase;

    private function ownerUser(): array
    {
        $account = Account::factory()->create();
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

    public function test_api_responses_expose_request_id_header(): void
    {
        $this->ownerUser();

        $response = $this->getJson('/api/v1/me')->assertOk();
        $header = (string) $response->headers->get('X-Request-Id');

        $this->assertNotSame('', trim($header));
    }

    public function test_agent_audit_properties_include_request_id(): void
    {
        [$account, $team, $user] = $this->ownerUser();

        $agent = Agent::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'name' => 'Obs Agent',
            'is_active' => true,
        ]);
        $run = $this->postJson("/api/v1/agents/{$agent->id}/test-run", [
            'trigger_type' => 'manual',
            'idempotency_key' => 'obs-agent-1',
        ])->assertOk();
        $runId = (string) $run->json('data.id');
        $detail = $this->getJson("/api/v1/agents/{$agent->id}/runs/{$runId}")->assertOk();
        $actionId = (string) ($detail->json('data.actions.0.id') ?? '');
        $this->assertNotSame('', $actionId);

        $exec = $this->postJson("/api/v1/agent-actions/{$actionId}/approve")->assertOk();
        $requestId = (string) $exec->headers->get('X-Request-Id');

        $audit = AuditLog::query()
            ->where('account_id', $account->id)
            ->where('action', 'agent.action.approved')
            ->where('subject_id', $actionId)
            ->latest('created_at')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($requestId, (string) (($audit->properties ?? [])['request_id'] ?? ''));
    }

    public function test_workflow_retry_audit_includes_request_id_and_run_ids(): void
    {
        [$account, $team, $user] = $this->ownerUser();

        Invoice::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'status' => 'sent',
            'due_date' => now()->toDateString(),
            'balance_due' => 100,
            'total_ht' => 100,
            'total_ttc' => 100,
            'currency' => 'EUR',
            'sequence_number' => 1,
        ]);

        Http::fake([
            'https://example.test/*' => Http::sequence()
                ->push(['ok' => false], 500)
                ->push(['ok' => true], 200),
        ]);

        $workflow = $this->postJson('/api/v1/workflows', [
            'name' => 'Obs Workflow',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'team_id' => $team->id,
            'definition_json' => [
                'days' => [0],
                'actions' => [[
                    'type' => 'webhook',
                    'payload' => ['url' => 'https://example.test/hook', 'method' => 'POST'],
                ]],
            ],
        ])->assertCreated();

        $workflowId = (string) $workflow->json('data.id');
        $execute = $this->postJson("/api/v1/workflows/{$workflowId}/run-test", ['mode' => 'execute'])->assertOk();
        $runId = (string) $execute->json('data.run_id');
        $detail = $this->getJson("/api/v1/workflows/{$workflowId}/runs/{$runId}")->assertOk();
        $itemId = (string) ($detail->json('data.items.0.id') ?? '');
        $this->assertNotSame('', $itemId);

        $retry = $this->postJson("/api/v1/workflows/{$workflowId}/runs/{$runId}/retry", [
            'item_id' => $itemId,
            'idempotency_key' => 'obs-retry-1',
        ])->assertOk();
        $requestId = (string) $retry->headers->get('X-Request-Id');
        $newRunId = (string) $retry->json('data.run_id');

        $audit = AuditLog::query()
            ->where('account_id', $account->id)
            ->where('action', 'workflow_run_item_retry')
            ->latest('created_at')
            ->first();

        $this->assertNotNull($audit);
        $diff = (array) (($audit->diff_json ?? null) ?: ($audit->properties ?? []));
        $this->assertSame($requestId, (string) ($diff['request_id'] ?? ''));
        $this->assertSame($runId, (string) ($diff['run_id'] ?? ''));
        $this->assertSame($newRunId, (string) ($diff['new_run_id'] ?? ''));
    }
}
