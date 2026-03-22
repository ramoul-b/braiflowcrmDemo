<?php

namespace Tests\Feature\Workflows;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkflowLogsTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOwnerUser(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($user);
        return [$account, $team, $user];
    }

    public function test_run_test_returns_logs_and_logs_endpoint_lists(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        // Create a workflow
        $wf = $this->postJson('/api/v1/workflows', [
            'name' => 'Due reminders',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'team_id' => $team->id,
            'definition_json' => ['days' => [-3, 3], 'actions' => ['email' => false, 'activity' => false]],
        ]);
        $wf->assertCreated();
        $workflowId = $wf->json('data.id');

        // Run test
        $run = $this->postJson("/api/v1/workflows/{$workflowId}/run-test");
        $run->assertOk();
        $this->assertIsArray($run->json('data.logs'));
        $this->assertNotNull($run->json('data.candidates'));

        // Fetch logs
        $logs = $this->getJson("/api/v1/workflows/{$workflowId}/logs?per_page=5");
        $logs->assertOk();
        $this->assertIsArray($logs->json('data.data'));
        $this->assertNotNull($logs->json('data.meta.total'));
    }
}

