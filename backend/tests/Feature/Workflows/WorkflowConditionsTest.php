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

class WorkflowConditionsTest extends TestCase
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

    public function test_run_test_evaluates_advanced_conditions(): void
    {
        [$account, $team, $user] = $this->ownerUser();

        Invoice::query()->create([
            'id' => (string) \Str::ulid(),
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'status' => 'sent',
            'due_date' => now()->toDateString(),
            'balance_due' => 150,
            'total_ht' => 150,
            'total_ttc' => 150,
            'currency' => 'EUR',
            'sequence_number' => 3,
        ]);

        $create = $this->postJson('/api/v1/workflows', [
            'name' => 'WF Conditions',
            'type' => 'invoice_due_reminders',
            'active' => true,
            'team_id' => $team->id,
            'definition_json' => [
                'days' => [0],
                'conditions' => [
                    'operator' => 'AND',
                    'rules' => [
                        ['field' => 'status', 'op' => 'eq', 'value' => 'sent'],
                        ['field' => 'status', 'op' => 'neq', 'value' => 'paid'],
                        ['field' => 'balance_due', 'op' => 'gt', 'value' => 100],
                        ['field' => 'sequence_number', 'op' => 'lt', 'value' => 10],
                        ['field' => 'currency', 'op' => 'contains', 'value' => 'UR'],
                    ],
                ],
                'actions' => ['email' => false, 'activity' => false],
            ],
        ])->assertCreated();

        $wfId = (string) $create->json('data.id');
        $run = $this->postJson("/api/v1/workflows/{$wfId}/run-test")->assertOk();

        $this->assertSame(1, (int) ($run->json('data.metrics.candidates') ?? 0));
        $this->assertSame(1, (int) ($run->json('data.metrics.matched') ?? 0));
        $this->assertTrue((bool) ($run->json('data.items.0.matched') ?? false));
        $this->assertSame('AND', (string) ($run->json('data.items.0.evaluation.operator') ?? ''));
    }

    public function test_validate_definition_rejects_unknown_condition_operator(): void
    {
        $this->ownerUser();

        $resp = $this->postJson('/api/v1/workflows/validate', [
            'type' => 'invoice_due_reminders',
            'definition_json' => [
                'days' => [0],
                'conditions' => [
                    'operator' => 'AND',
                    'rules' => [
                        ['field' => 'status', 'op' => 'between', 'value' => 'sent'],
                    ],
                ],
                'actions' => ['email' => false, 'activity' => false],
            ],
        ])->assertStatus(422);

        $errors = (array) $resp->json('errors');
        $this->assertNotEmpty($errors);
        $this->assertSame('conditions.rules[0].op', (string) ($errors[0]['path'] ?? ''));
    }
}

