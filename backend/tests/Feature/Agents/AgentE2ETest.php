<?php

namespace Tests\Feature\Agents;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AgentE2ETest extends TestCase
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

    public function test_agent_e2e_create_test_run_approve_reject_and_execute(): void
    {
        [$account, $team, $user] = $this->ownerUser();

        $create = $this->postJson('/api/v1/agents', [
            'name' => 'E2E Agent',
            'role' => 'assistant',
            'is_active' => true,
            'config_json' => [
                'actions' => [
                    [
                        'action_type' => 'send_email',
                        'payload_json' => ['subject' => 'A', 'body' => 'B'],
                        'requires_approval' => true,
                    ],
                    [
                        'action_type' => 'create_task',
                        'payload_json' => ['title' => 'Call customer'],
                        'requires_approval' => true,
                    ],
                ],
            ],
        ])->assertCreated();

        $agentId = (string) $create->json('data.id');
        $this->assertNotSame('', $agentId);

        $run = $this->postJson("/api/v1/agents/{$agentId}/test-run", [
            'trigger_type' => 'manual',
            'idempotency_key' => 'e2e-run-001',
        ])->assertOk();
        $runId = (string) $run->json('data.id');
        $this->assertNotSame('', $runId);
        $this->assertSame('success', (string) $run->json('data.status'));

        $runDetail = $this->getJson("/api/v1/agents/{$agentId}/runs/{$runId}")->assertOk();
        $actions = collect((array) $runDetail->json('data.actions'));
        $this->assertCount(2, $actions);
        $this->assertTrue($actions->every(fn ($a) => ($a['status'] ?? null) === 'proposed'));

        $firstActionId = (string) ($actions->first()['id'] ?? '');
        $secondActionId = (string) ($actions->values()->get(1)['id'] ?? '');
        $this->assertNotSame('', $firstActionId);
        $this->assertNotSame('', $secondActionId);

        $this->postJson("/api/v1/agent-actions/{$firstActionId}/reject", [
            'comment' => 'Not needed',
        ])->assertOk()->assertJsonPath('data.status', 'rejected');

        $this->postJson("/api/v1/agent-actions/{$secondActionId}/approve", [
            'comment' => 'Proceed',
        ])->assertOk()->assertJsonPath('data.status', 'approved');

        $this->postJson("/api/v1/agent-actions/{$secondActionId}/execute")
            ->assertOk()
            ->assertJsonPath('data.idempotent_replay', false)
            ->assertJsonPath('data.action.status', 'executed');

        $this->postJson("/api/v1/agent-actions/{$secondActionId}/execute")
            ->assertOk()
            ->assertJsonPath('data.idempotent_replay', true)
            ->assertJsonPath('data.action.status', 'executed');

        $inbox = $this->getJson('/api/v1/agent-actions?status=proposed')->assertOk();
        $this->assertCount(0, (array) $inbox->json('data.data'));

        $logs = $this->getJson("/api/v1/agents/{$agentId}/logs")->assertOk();
        $statuses = collect((array) $logs->json('data.data'))->pluck('status')->all();
        $this->assertContains('rejected', $statuses);
        $this->assertContains('executed', $statuses);
    }
}
