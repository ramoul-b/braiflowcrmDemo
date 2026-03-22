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

class WorkflowAdvancedActionsTest extends TestCase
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

    public function test_run_test_simulates_advanced_actions(): void
    {
        [$account, $team, $user] = $this->ownerUser();

        Invoice::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'status' => 'sent',
            'due_date' => now()->toDateString(),
            'balance_due' => 240,
            'total_ht' => 240,
            'total_ttc' => 240,
            'currency' => 'EUR',
            'sequence_number' => 9,
        ]);

        $create = $this->postJson('/api/v1/workflows', [
            'name' => 'WF Advanced Actions',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'team_id' => $team->id,
            'definition_json' => [
                'days' => [0],
                'conditions' => [
                    'operator' => 'AND',
                    'rules' => [
                        ['field' => 'status', 'op' => 'eq', 'value' => 'sent'],
                    ],
                ],
                'actions' => [
                    ['type' => 'create_activity', 'payload' => ['title' => 'Relance auto']],
                    ['type' => 'update_entity_field', 'payload' => ['entity' => 'invoice', 'field' => 'notes', 'value' => 'WF note']],
                    ['type' => 'delay', 'payload' => ['minutes' => 15]],
                    ['type' => 'webhook', 'payload' => ['url' => 'https://example.com/hooks/workflow', 'method' => 'POST']],
                ],
            ],
        ])->assertCreated();

        $wfId = (string) $create->json('data.id');
        $run = $this->postJson("/api/v1/workflows/{$wfId}/run-test", ['mode' => 'simulate'])
            ->assertOk();

        $actions = (array) $run->json('data.items.0.actions');
        $types = collect($actions)->pluck('type')->values()->all();
        $statuses = collect($actions)->pluck('status')->values()->all();

        $this->assertEqualsCanonicalizing(
            ['create_activity', 'update_entity_field', 'delay', 'webhook'],
            $types
        );
        $this->assertEqualsCanonicalizing(
            ['simulated', 'simulated', 'simulated', 'simulated'],
            $statuses
        );
    }
}

