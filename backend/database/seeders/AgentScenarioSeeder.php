<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Agent;
use App\Models\AgentAction;
use App\Models\AgentActionApproval;
use App\Models\AgentConfigVersion;
use App\Models\AgentRun;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class AgentScenarioSeeder extends Seeder
{
    public function run(): void
    {
        $accountId = '01kf38431q1ct3wjjt366jfcj7';
        $userId = 2;
        $userEmail = 'badr.ramoul@gmail.com';

        $account = Account::query()->find($accountId);
        if (! $account) {
            $account = new Account();
            $account->id = $accountId;
            $account->name = 'Badr CRM';
            $account->locale = 'fr';
            $account->currency = 'EUR';
            $account->timezone = 'Europe/Paris';
            $account->plan = 'standard';
            $account->features = ['packs' => ['base']];
            $account->save();
        }

        $team = Team::query()->where('account_id', $account->id)->where('is_default', true)->first();
        if (! $team) {
            $team = Team::query()->create([
                'account_id' => $account->id,
                'name' => 'Sales',
                'is_default' => true,
            ]);
        }

        $user = User::query()->whereKey($userId)->first();
        if (! $user) {
            $user = new User();
            $user->id = $userId;
            $user->name = 'Badr Ramoul';
            $user->email = $userEmail;
            $user->password = Hash::make('password');
            $user->account_id = $account->id;
            $user->team_id = $team->id;
            $user->save();
        } else {
            $user->forceFill([
                'email' => $userEmail,
                'account_id' => $account->id,
                'team_id' => $team->id,
            ])->save();
        }

        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        if (! $user->hasRole('owner')) {
            $user->assignRole('owner');
        }
        $registrar->setPermissionsTeamId(null);

        $agents = [
            [
                'name' => 'Sales Assistant',
                'role' => 'assistant',
                'model_provider' => 'openai',
                'model_name' => 'gpt-4o-mini',
                'scope_json' => ['entities' => ['deals' => true, 'quotes' => true, 'contacts' => true]],
                'is_active' => true,
                'config_json' => [
                    'objective' => 'Follow up on quotes and keep deals moving.',
                    'actions' => [
                        [
                            'action_type' => 'send_email',
                            'payload_json' => ['subject' => 'Follow-up', 'body' => 'Checking in about your quote.'],
                            'requires_approval' => true,
                        ],
                        [
                            'action_type' => 'move_stage',
                            'payload_json' => ['pipeline' => 'Default', 'stage' => 'Negotiation'],
                            'requires_approval' => true,
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Collections Agent',
                'role' => 'assistant',
                'model_provider' => 'openai',
                'model_name' => 'gpt-4o-mini',
                'scope_json' => ['entities' => ['invoices' => true]],
                'is_active' => true,
                'config_json' => [
                    'objective' => 'Handle overdue invoices politely.',
                    'actions' => [
                        [
                            'action_type' => 'send_email',
                            'payload_json' => ['subject' => 'Invoice overdue', 'body' => 'Reminder about your invoice.'],
                            'requires_approval' => true,
                        ],
                        [
                            'action_type' => 'webhook',
                            'payload_json' => ['url' => 'https://hooks.example.test/invoice-overdue', 'method' => 'POST'],
                            'requires_approval' => true,
                        ],
                    ],
                ],
            ],
        ];

        $createdAgents = [];
        foreach ($agents as $payload) {
            $agent = Agent::query()->firstOrCreate([
                'account_id' => $account->id,
                'name' => $payload['name'],
            ], [
                'role' => $payload['role'],
                'scope_json' => $payload['scope_json'],
                'model_provider' => $payload['model_provider'],
                'model_name' => $payload['model_name'],
                'is_active' => $payload['is_active'],
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $configVersion = AgentConfigVersion::query()
                ->where('agent_id', $agent->id)
                ->where('version', 1)
                ->first();
            if (! $configVersion) {
                $configVersion = AgentConfigVersion::query()->create([
                    'agent_id' => $agent->id,
                    'account_id' => $account->id,
                    'version' => 1,
                    'config_json' => $payload['config_json'],
                    'created_by' => $user->id,
                ]);
            }
            if (! $agent->current_config_version_id) {
                $agent->update(['current_config_version_id' => $configVersion->id]);
            }

            $createdAgents[] = $agent->fresh();
        }

        foreach ($createdAgents as $agent) {
            $run1Key = 'agent-seed-run-1-'.$agent->id;
            $run1 = AgentRun::query()->firstOrCreate([
                'agent_id' => $agent->id,
                'idempotency_key' => $run1Key,
            ], [
                'account_id' => $account->id,
                'status' => 'success',
                'trigger_type' => 'manual',
                'started_at' => now()->subMinutes(10),
                'ended_at' => now()->subMinutes(9),
                'created_by' => $user->id,
            ]);

            $run2Key = 'agent-seed-run-2-'.$agent->id;
            $run2 = AgentRun::query()->firstOrCreate([
                'agent_id' => $agent->id,
                'idempotency_key' => $run2Key,
            ], [
                'account_id' => $account->id,
                'status' => 'success',
                'trigger_type' => 'event',
                'started_at' => now()->subMinutes(5),
                'ended_at' => now()->subMinutes(4),
                'created_by' => $user->id,
            ]);

            $emailAction = AgentAction::query()->firstOrCreate([
                'agent_id' => $agent->id,
                'idempotency_key' => 'seed-email-'.$agent->id,
            ], [
                'run_id' => $run1->id,
                'account_id' => $account->id,
                'status' => 'proposed',
                'action_type' => 'send_email',
                'payload_json' => ['subject' => 'Seeded email', 'body' => 'Test email from agent seeder.'],
                'entity_type' => 'Invoice',
                'entity_id' => (string) Str::ulid(),
                'requires_approval' => true,
            ]);

            $webhookAction = AgentAction::query()->firstOrCreate([
                'agent_id' => $agent->id,
                'idempotency_key' => 'seed-webhook-'.$agent->id,
            ], [
                'run_id' => $run1->id,
                'account_id' => $account->id,
                'status' => 'approved',
                'action_type' => 'webhook',
                'payload_json' => ['url' => 'https://hooks.example.test/agent', 'method' => 'POST'],
                'entity_type' => 'Deal',
                'entity_id' => (string) Str::ulid(),
                'requires_approval' => true,
                'executed_at' => now()->subMinutes(8),
            ]);

            $moveStageAction = AgentAction::query()->firstOrCreate([
                'agent_id' => $agent->id,
                'idempotency_key' => 'seed-move-stage-'.$agent->id,
            ], [
                'run_id' => $run1->id,
                'account_id' => $account->id,
                'status' => 'rejected',
                'action_type' => 'move_stage',
                'payload_json' => ['pipeline' => 'Default', 'stage' => 'Negotiation'],
                'entity_type' => 'Deal',
                'entity_id' => (string) Str::ulid(),
                'requires_approval' => true,
            ]);

            AgentActionApproval::query()->firstOrCreate([
                'agent_action_id' => $webhookAction->id,
                'decision' => 'approved',
            ], [
                'account_id' => $account->id,
                'approved_by' => $user->id,
                'comment' => 'Approved by seed',
                'decided_at' => now()->subMinutes(8),
            ]);

            AgentActionApproval::query()->firstOrCreate([
                'agent_action_id' => $moveStageAction->id,
                'decision' => 'rejected',
            ], [
                'account_id' => $account->id,
                'approved_by' => $user->id,
                'comment' => 'Rejected by seed',
                'decided_at' => now()->subMinutes(7),
            ]);

            AgentAction::query()->firstOrCreate([
                'agent_id' => $agent->id,
                'idempotency_key' => 'seed-update-field-'.$agent->id,
            ], [
                'run_id' => $run2->id,
                'account_id' => $account->id,
                'status' => 'approved',
                'action_type' => 'update_field',
                'payload_json' => ['field' => 'priority', 'value' => 'high'],
                'entity_type' => 'Contact',
                'entity_id' => (string) Str::ulid(),
                'requires_approval' => false,
                'executed_at' => now()->subMinutes(4),
            ]);

            AgentActionApproval::query()->firstOrCreate([
                'agent_action_id' => $emailAction->id,
                'decision' => 'approved',
            ], [
                'account_id' => $account->id,
                'approved_by' => $user->id,
                'comment' => 'Auto-approved for test',
                'decided_at' => now()->subMinutes(9),
            ]);
        }
    }
}
