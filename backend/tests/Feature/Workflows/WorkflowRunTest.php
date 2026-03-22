<?php

namespace Tests\Feature\Workflows;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use App\Models\WorkflowRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkflowRunTest extends TestCase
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

    public function test_run_test_workflow_logs_entries(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        $create = $this->postJson('/api/v1/workflows', [
            'name' => 'Due reminders',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'team_id' => $team->id,
            'definition_json' => ['days' => [-3, 3, 15], 'actions' => ['email' => true, 'activity' => true]],
        ]);
        $create->assertCreated();
        $id = $create->json('data.id');

        $run = $this->postJson("/api/v1/workflows/{$id}/run-test");
        $run->assertOk();
        $run->assertJsonStructure(['data' => ['candidates']]);
    }

    public function test_run_test_simulate_does_not_persist_run_rows(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        $create = $this->postJson('/api/v1/workflows', [
            'name' => 'Simulate no writes',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'team_id' => $team->id,
            'definition_json' => ['days' => [0], 'actions' => ['email' => false, 'activity' => false]],
        ])->assertCreated();
        $id = (string) $create->json('data.id');

        $before = WorkflowRun::query()->where('workflow_id', $id)->count();
        $run = $this->postJson("/api/v1/workflows/{$id}/run-test", ['mode' => 'simulate'])
            ->assertOk();

        $this->assertNull($run->json('data.run_id'));
        $after = WorkflowRun::query()->where('workflow_id', $id)->count();
        $this->assertSame($before, $after);
    }
}
