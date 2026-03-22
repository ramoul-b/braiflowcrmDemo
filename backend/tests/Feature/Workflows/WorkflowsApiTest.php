<?php

namespace Tests\Feature\Workflows;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkflowsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function ownerUser(): array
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

    public function test_workflows_crud_and_run_test(): void
    {
        [$account, $team, $user] = $this->ownerUser();

        // Create an invoice due today to be a candidate (status sent)
        $invoice = Invoice::query()->create([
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

        // Create workflow invoice_due_reminders with days [0] (today)
        $create = $this->postJson('/api/v1/workflows', [
            'name' => 'Relances',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'definition_json' => ['days' => [0]],
        ]);
        $create->assertCreated();
        $wfId = $create->json('data.id');

        // Index and show
        $this->getJson('/api/v1/workflows')->assertOk();
        $this->getJson("/api/v1/workflows/{$wfId}")->assertOk();

        // Run test (simulate): expect candidates >= 1
        $test = $this->postJson("/api/v1/workflows/{$wfId}/run-test");
        $test->assertOk();
        $this->assertGreaterThanOrEqual(1, (int) ($test->json('data.candidates') ?? 0));

        // Update
        $this->patchJson("/api/v1/workflows/{$wfId}", ['active' => false])->assertOk();

        // Delete
        $this->deleteJson("/api/v1/workflows/{$wfId}")->assertNoContent();
    }
}

