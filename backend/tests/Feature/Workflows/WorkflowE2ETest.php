<?php

namespace Tests\Feature\Workflows;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkflowE2ETest extends TestCase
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

    public function test_workflow_e2e_create_publish_run_and_retry(): void
    {
        [$account, $team, $user] = $this->ownerUser();

        // Candidate invoice for the workflow.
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

        // First webhook call fails (execute run), second succeeds (retry run).
        Http::fake([
            'https://example.test/*' => Http::sequence()
                ->push(['ok' => false], 500)
                ->push(['ok' => true], 200),
        ]);

        $create = $this->postJson('/api/v1/workflows', [
            'name' => 'E2E Workflow',
            'type' => 'invoice_due_reminders',
            'active' => false,
            'status' => 'draft',
            'team_id' => $team->id,
            'definition_json' => [
                'days' => [0],
                'actions' => [
                    [
                        'type' => 'webhook',
                        'payload' => [
                            'url' => 'https://example.test/hook',
                            'method' => 'POST',
                            'body' => ['kind' => 'invoice_due'],
                        ],
                    ],
                ],
            ],
        ])->assertCreated();

        $workflowId = (string) $create->json('data.id');

        $this->postJson("/api/v1/workflows/{$workflowId}/publish")
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $simulate = $this->postJson("/api/v1/workflows/{$workflowId}/run-test", ['mode' => 'simulate']);
        $simulate->assertOk();
        $this->assertGreaterThanOrEqual(1, (int) ($simulate->json('data.metrics.candidates') ?? 0));
        $this->assertNull($simulate->json('data.run_id'));

        $execute = $this->postJson("/api/v1/workflows/{$workflowId}/run-test", ['mode' => 'execute']);
        $execute->assertOk();
        $runId = (string) $execute->json('data.run_id');
        $this->assertNotSame('', $runId);
        $this->assertSame('partial', (string) $execute->json('data.status'));

        $this->getJson("/api/v1/workflows/{$workflowId}/runs")
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $runId);

        $runDetail = $this->getJson("/api/v1/workflows/{$workflowId}/runs/{$runId}")->assertOk();
        $itemId = (string) ($runDetail->json('data.items.0.id') ?? '');
        $this->assertNotSame('', $itemId);

        $retryKey = 'retry-e2e-0001';
        $retry = $this->postJson("/api/v1/workflows/{$workflowId}/runs/{$runId}/retry", [
            'item_id' => $itemId,
            'idempotency_key' => $retryKey,
        ])->assertOk();
        $retry->assertJsonPath('data.idempotent_replay', false);
        $this->assertSame('success', (string) $retry->json('data.status'));

        $retryReplay = $this->postJson("/api/v1/workflows/{$workflowId}/runs/{$runId}/retry", [
            'item_id' => $itemId,
            'idempotency_key' => $retryKey,
        ])->assertOk();
        $retryReplay->assertJsonPath('data.idempotent_replay', true);
    }
}

