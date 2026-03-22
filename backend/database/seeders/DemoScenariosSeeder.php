<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Agent;
use App\Models\AgentAction;
use App\Models\AgentActionApproval;
use App\Models\AgentConfigVersion;
use App\Models\AgentRun;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Stage;
use App\Models\Tax;
use App\Models\Team;
use App\Models\User;
use App\Models\Workflow;
use App\Services\QuoteNumberingService;
use App\Services\QuoteTotalsService;
use App\Services\WorkflowRunService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DemoScenariosSeeder extends Seeder
{
    /**
     * @param array{
     *   account_name?:string,
     *   owner_email?:string,
     *   password?:string,
     *   reset?:bool
     * } $options
     */
    public function run(array $options = []): void
    {
        $accountName = (string) ($options['account_name'] ?? 'Braiflow Demo Scenarios');
        $ownerEmail = (string) ($options['owner_email'] ?? 'demo.owner@braiflow.local');
        $password = (string) ($options['password'] ?? 'password');
        $reset = (bool) ($options['reset'] ?? false);

        if ($reset) {
            $existing = Account::query()->where('name', $accountName)->first();
            if ($existing) {
                $existing->delete();
            }
        }

        $account = Account::query()->firstOrCreate(
            ['name' => $accountName],
            [
                'locale' => 'fr',
                'currency' => 'EUR',
                'timezone' => 'Europe/Paris',
                'plan' => 'standard',
                'features' => [
                    'packs' => ['base', 'italy', 'france'],
                    'automations' => true,
                    'agents_ai' => true,
                    'agents_ai_auto' => true,
                    'limits' => [
                        'automations' => [
                            'quotas' => [
                                'workflow_run_test' => ['max' => 500, 'decay_seconds' => 3600],
                            ],
                        ],
                        'agents_ai_auto' => [
                            'daily_max_auto_exec' => 300,
                            'blocked_action_types' => ['delete_record'],
                            'quotas' => [
                                'agent_action_execute_auto' => ['max' => 400, 'decay_seconds' => 3600],
                            ],
                        ],
                    ],
                ],
            ]
        );

        $teams = [
            'Sales' => Team::query()->firstOrCreate(
                ['account_id' => $account->id, 'name' => 'Sales'],
                ['is_default' => true]
            ),
            'Finance' => Team::query()->firstOrCreate(
                ['account_id' => $account->id, 'name' => 'Finance'],
                ['is_default' => false]
            ),
            'Operations' => Team::query()->firstOrCreate(
                ['account_id' => $account->id, 'name' => 'Operations'],
                ['is_default' => false]
            ),
        ];

        foreach ($teams as $team) {
            app(SyncAccountRoles::class)($account, $team);
        }

        $users = [
            $this->upsertUser($account, $teams['Sales'], 'Demo Owner', $ownerEmail, $password, 'owner'),
            $this->upsertUser($account, $teams['Sales'], 'Sales Manager', 'sales.manager@braiflow.local', $password, 'sales_manager'),
            $this->upsertUser($account, $teams['Sales'], 'Sales Rep 1', 'sales.rep1@braiflow.local', $password, 'sales_rep'),
            $this->upsertUser($account, $teams['Sales'], 'Sales Rep 2', 'sales.rep2@braiflow.local', $password, 'sales_rep'),
            $this->upsertUser($account, $teams['Finance'], 'Finance Lead', 'finance.lead@braiflow.local', $password, 'finance'),
            $this->upsertUser($account, $teams['Finance'], 'Analyst BI', 'analyst.bi@braiflow.local', $password, 'analyst'),
            $this->upsertUser($account, $teams['Operations'], 'Ops Admin', 'ops.admin@braiflow.local', $password, 'admin'),
            $this->upsertUser($account, $teams['Operations'], 'Ops Manager', 'ops.manager@braiflow.local', $password, 'sales_manager'),
        ];

        [$pipeline, $stages] = $this->seedPipeline($account, $teams['Sales']);
        [$taxes, $products] = $this->seedCatalog($account, $teams, $users[0]);
        [$companies, $contacts] = $this->seedCompaniesAndContacts($account, $teams, $users);
        $this->seedLeadsAndDeals($account, $teams, $users, $pipeline, $stages, $companies, $contacts);
        $quotes = $this->seedQuotes($account, $teams, $users, $companies, $contacts, $products, $taxes);
        $invoices = $this->seedInvoices($account, $teams, $users, $companies, $contacts, $quotes);
        $this->seedWorkflows($account, $teams, $users, $invoices);
        $this->seedAgents($account, $teams, $users);
    }

    private function upsertUser(
        Account $account,
        Team $team,
        string $name,
        string $email,
        string $password,
        string $role
    ): User {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'account_id' => $account->id,
                'team_id' => $team->id,
            ]
        );

        $user->forceFill([
            'name' => $name,
            'account_id' => $account->id,
            'team_id' => $team->id,
        ])->save();

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
        $registrar->setPermissionsTeamId(null);

        return $user->fresh();
    }

    /**
     * @return array{0:Pipeline,1:\Illuminate\Support\Collection<int,Stage>}
     */
    private function seedPipeline(Account $account, Team $team): array
    {
        $pipeline = Pipeline::query()->firstOrCreate(
            ['account_id' => $account->id, 'name' => 'Default'],
            ['team_id' => $team->id]
        );

        $stageNames = ['New', 'Contacted', 'Qualified', 'Proposal', 'Negotiation', 'Won', 'Lost'];
        foreach ($stageNames as $position => $stageName) {
            Stage::query()->firstOrCreate(
                [
                    'account_id' => $account->id,
                    'pipeline_id' => $pipeline->id,
                    'name' => $stageName,
                ],
                ['position' => $position]
            );
        }

        return [$pipeline, $pipeline->stages()->orderBy('position')->get()];
    }

    /**
     * @return array{0:array<string,Tax>,1:\Illuminate\Support\Collection<int,Product>}
     */
    private function seedCatalog(Account $account, array $teams, User $owner): array
    {
        $taxes = [
            'vat22' => Tax::query()->firstOrCreate(
                ['account_id' => $account->id, 'code' => 'VAT22'],
                ['name' => 'VAT 22%', 'rate' => 22, 'active' => true]
            ),
            'vat20' => Tax::query()->firstOrCreate(
                ['account_id' => $account->id, 'code' => 'VAT20'],
                ['name' => 'VAT 20%', 'rate' => 20, 'active' => true]
            ),
            'vat10' => Tax::query()->firstOrCreate(
                ['account_id' => $account->id, 'code' => 'VAT10'],
                ['name' => 'VAT 10%', 'rate' => 10, 'active' => true]
            ),
            'vat0' => Tax::query()->firstOrCreate(
                ['account_id' => $account->id, 'code' => 'VAT0'],
                ['name' => 'VAT 0%', 'rate' => 0, 'active' => true]
            ),
        ];

        $products = collect();
        $productRows = [
            ['sku' => 'CONS-DAY', 'name' => 'Consulting Day', 'unit_price' => 850, 'tax' => 'vat22'],
            ['sku' => 'CRM-IMPL', 'name' => 'CRM Implementation', 'unit_price' => 4200, 'tax' => 'vat20'],
            ['sku' => 'SUPPORT-M', 'name' => 'Support Monthly', 'unit_price' => 390, 'tax' => 'vat20'],
            ['sku' => 'TRAIN-ONB', 'name' => 'Onboarding Training', 'unit_price' => 1200, 'tax' => 'vat10'],
            ['sku' => 'AUDIT-AI', 'name' => 'AI Process Audit', 'unit_price' => 2600, 'tax' => 'vat22'],
            ['sku' => 'INT-WEBHOOK', 'name' => 'Webhook Integration', 'unit_price' => 1600, 'tax' => 'vat0'],
        ];
        foreach ($productRows as $row) {
            $products->push(Product::query()->firstOrCreate(
                ['account_id' => $account->id, 'sku' => $row['sku']],
                [
                    'team_id' => $teams['Sales']->id,
                    'owner_id' => $owner->id,
                    'name' => $row['name'],
                    'unit_price' => $row['unit_price'],
                    'currency' => 'EUR',
                    'tax_id' => $taxes[$row['tax']]->id,
                    'active' => true,
                ]
            ));
        }

        return [$taxes, $products];
    }

    /**
     * @return array{0:\Illuminate\Support\Collection<int,Company>,1:\Illuminate\Support\Collection<int,Contact>}
     */
    private function seedCompaniesAndContacts(Account $account, array $teams, array $users): array
    {
        $companies = collect();
        $companyRows = [
            ['name' => 'Electric Yacht Service SRLS', 'domain' => 'electric-yacht.demo', 'team' => 'Operations', 'country' => 'IT', 'it_tax_code' => '02709080903'],
            ['name' => 'Globex Industrie', 'domain' => 'globex-industrie.demo', 'team' => 'Sales', 'country' => 'FR', 'fr_vat_number' => 'FR12345678901'],
            ['name' => 'Nordic Data Labs', 'domain' => 'nordic-data.demo', 'team' => 'Sales', 'country' => 'DE'],
            ['name' => 'Aqua Marina Group', 'domain' => 'aqua-marina.demo', 'team' => 'Operations', 'country' => 'IT', 'it_tax_code' => '12345678901'],
            ['name' => 'Maison Rivière', 'domain' => 'maison-riviere.demo', 'team' => 'Finance', 'country' => 'FR'],
            ['name' => 'Orion Logistics', 'domain' => 'orion-logistics.demo', 'team' => 'Finance', 'country' => 'ES'],
        ];

        foreach ($companyRows as $idx => $row) {
            $team = $teams[$row['team']];
            $owner = $users[$idx % count($users)];
            $companies->push(Company::query()->firstOrCreate(
                ['account_id' => $account->id, 'domain' => $row['domain']],
                [
                    'team_id' => $team->id,
                    'owner_id' => $owner->id,
                    'name' => $row['name'],
                    'website' => 'https://'.$row['domain'],
                    'country' => $row['country'],
                    'it_tax_code' => $row['it_tax_code'] ?? null,
                    'fr_vat_number' => $row['fr_vat_number'] ?? null,
                ]
            ));
        }

        $contacts = collect();
        $contactRows = [
            ['first_name' => 'Marco', 'last_name' => 'Bianchi', 'email' => 'marco@electric-yacht.demo'],
            ['first_name' => 'Claire', 'last_name' => 'Dubois', 'email' => 'claire@globex-industrie.demo'],
            ['first_name' => 'Jonas', 'last_name' => 'Meyer', 'email' => 'jonas@nordic-data.demo'],
            ['first_name' => 'Luca', 'last_name' => 'Romano', 'email' => 'luca@aqua-marina.demo'],
            ['first_name' => 'Nora', 'last_name' => 'Martin', 'email' => 'nora@maison-riviere.demo'],
            ['first_name' => 'Pablo', 'last_name' => 'Garcia', 'email' => 'pablo@orion-logistics.demo'],
        ];
        foreach ($contactRows as $idx => $row) {
            $company = $companies[$idx % $companies->count()];
            $contacts->push(Contact::query()->firstOrCreate(
                ['account_id' => $account->id, 'email' => $row['email']],
                [
                    'team_id' => $company->team_id,
                    'owner_id' => $company->owner_id,
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'phone' => '+33'.str_pad((string) (700000000 + $idx), 9, '0', STR_PAD_LEFT),
                    'company_id' => $company->id,
                    'locale' => 'fr',
                    'timezone' => 'Europe/Paris',
                ]
            ));
            $company->contacts()->syncWithoutDetaching([$contacts->last()->id]);
        }

        return [$companies, $contacts];
    }

    private function seedLeadsAndDeals(
        Account $account,
        array $teams,
        array $users,
        Pipeline $pipeline,
        $stages,
        $companies,
        $contacts
    ): void {
        $leadSpecs = [
            ['name' => 'Fleet electrification rollout', 'team' => 'Sales', 'score' => 82, 'amount' => 85000],
            ['name' => 'Renewal support contract', 'team' => 'Finance', 'score' => 70, 'amount' => 24000],
            ['name' => 'Automation workshop', 'team' => 'Operations', 'score' => 77, 'amount' => 31000],
            ['name' => 'New CRM onboarding', 'team' => 'Sales', 'score' => 64, 'amount' => 19000],
            ['name' => 'Late-payment process redesign', 'team' => 'Finance', 'score' => 88, 'amount' => 42000],
        ];
        foreach ($leadSpecs as $idx => $lead) {
            Lead::query()->firstOrCreate(
                ['account_id' => $account->id, 'name' => $lead['name']],
                [
                    'team_id' => $teams[$lead['team']]->id,
                    'owner_id' => $users[$idx % count($users)]->id,
                    'status' => ['new', 'contacted', 'qualified'][$idx % 3],
                    'source' => $idx % 2 === 0 ? 'inbound' : 'outbound',
                    'score' => $lead['score'],
                    'amount' => $lead['amount'],
                    'currency' => 'EUR',
                    'expected_close_date' => Carbon::now()->addDays(14 + $idx)->toDateString(),
                ]
            );
        }

        $dealSpecs = [
            ['name' => 'EYS - Preventive maintenance contract', 'team' => 'Operations', 'stage' => 'Negotiation', 'amount' => 56000],
            ['name' => 'Globex - CRM phase 2', 'team' => 'Sales', 'stage' => 'Proposal', 'amount' => 74000],
            ['name' => 'Orion - Recovery workflow setup', 'team' => 'Finance', 'stage' => 'Qualified', 'amount' => 33000],
            ['name' => 'Maison Rivière - Payment portal rollout', 'team' => 'Finance', 'stage' => 'Contacted', 'amount' => 18000],
            ['name' => 'Aqua Marina - AI assistant pilot', 'team' => 'Operations', 'stage' => 'New', 'amount' => 47000],
        ];
        foreach ($dealSpecs as $idx => $dealSpec) {
            $stage = $stages->firstWhere('name', $dealSpec['stage']) ?? $stages->first();
            Deal::query()->firstOrCreate(
                ['account_id' => $account->id, 'name' => $dealSpec['name']],
                [
                    'team_id' => $teams[$dealSpec['team']]->id,
                    'owner_id' => $users[$idx % count($users)]->id,
                    'pipeline_id' => $pipeline->id,
                    'stage_id' => $stage?->id,
                    'company_id' => $companies[$idx % $companies->count()]->id,
                    'contact_id' => $contacts[$idx % $contacts->count()]->id,
                    'status' => 'open',
                    'position' => $idx,
                    'amount' => $dealSpec['amount'],
                    'currency' => 'EUR',
                ]
            );
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int,Quote>
     */
    private function seedQuotes(Account $account, array $teams, array $users, $companies, $contacts, $products, array $taxes)
    {
        $quoteNumbering = app(QuoteNumberingService::class);
        $quoteTotals = app(QuoteTotalsService::class);
        $quotes = collect();
        $statuses = ['draft', 'sent', 'accepted', 'declined', 'sent', 'accepted'];

        foreach ($statuses as $idx => $status) {
            $company = $companies[$idx % $companies->count()];
            $contact = $contacts[$idx % $contacts->count()];
            $owner = $users[$idx % count($users)];
            $quote = Quote::query()->firstOrCreate(
                ['account_id' => $account->id, 'notes' => 'Demo scenario quote #'.($idx + 1)],
                [
                    'team_id' => $teams['Sales']->id,
                    'owner_id' => $owner->id,
                    'number' => $quoteNumbering->nextNumber($account->id),
                    'status' => $status,
                    'issue_date' => Carbon::now()->subDays(2 + $idx)->toDateString(),
                    'due_date' => Carbon::now()->addDays(10 + $idx)->toDateString(),
                    'currency' => 'EUR',
                    'company_id' => $company->id,
                    'contact_id' => $contact->id,
                    'subtotal' => 0,
                    'tax_total' => 0,
                    'total' => 0,
                    'terms' => 'Net 30',
                ]
            );

            if ($quote->lines()->count() === 0) {
                for ($line = 0; $line < 3; $line++) {
                    $product = $products[($idx + $line) % $products->count()];
                    QuoteLine::query()->create([
                        'quote_id' => $quote->id,
                        'product_id' => $product->id,
                        'description' => $product->name,
                        'quantity' => 1 + $line,
                        'unit_price' => (float) $product->unit_price,
                        'discount_type' => $line === 1 ? 'percent' : 'none',
                        'discount_value' => $line === 1 ? 5 : 0,
                        'tax_id' => $product->tax_id ?: $taxes['vat20']->id,
                        'position' => $line,
                    ]);
                }
            }

            $quoteTotals->recalc($quote->fresh());
            $quotes->push($quote->fresh());
        }

        return $quotes;
    }

    /**
     * @return \Illuminate\Support\Collection<int,Invoice>
     */
    private function seedInvoices(Account $account, array $teams, array $users, $companies, $contacts, $quotes)
    {
        $invoices = collect();

        for ($idx = 0; $idx < 8; $idx++) {
            $quote = $quotes[$idx % $quotes->count()];
            $sequence = max(1, (int) (Invoice::query()->where('account_id', $account->id)->max('sequence_number') ?? 0) + 1);
            $status = ['draft', 'sent', 'sent', 'overdue', 'paid', 'sent', 'overdue', 'paid'][$idx];
            $total = (float) ($quote->total ?: 1200 + (100 * $idx));
            $balance = $status === 'paid' ? 0 : $total;

            $invoice = Invoice::query()->firstOrCreate(
                ['account_id' => $account->id, 'sequence_number' => $sequence],
                [
                    'team_id' => $teams['Finance']->id,
                    'owner_id' => $users[4]->id,
                    'quote_id' => $quote->id,
                    'company_id' => $companies[$idx % $companies->count()]->id,
                    'contact_id' => $contacts[$idx % $contacts->count()]->id,
                    'status' => $status,
                    'issue_date' => Carbon::now()->subDays(15 - $idx)->toDateString(),
                    'due_date' => Carbon::now()->subDays($idx % 4 === 0 ? 3 : 0)->toDateString(),
                    'balance_due' => $balance,
                    'total_ht' => round($total / 1.2, 2),
                    'total_ttc' => $total,
                    'currency' => 'EUR',
                ]
            );
            $invoices->push($invoice);
        }

        return $invoices;
    }

    private function seedWorkflows(Account $account, array $teams, array $users, $invoices): void
    {
        $workflowRows = [
            [
                'name' => 'Finance - Relance J+3/J+15',
                'team_id' => $teams['Finance']->id,
                'definition_json' => [
                    'days' => [3, 15],
                    'actions' => ['email' => false, 'activity' => true],
                ],
            ],
            [
                'name' => 'Ops - Factures échues aujourd\'hui',
                'team_id' => $teams['Operations']->id,
                'definition_json' => [
                    'days' => [0],
                    'actions' => ['email' => false, 'activity' => true],
                ],
            ],
            [
                'name' => 'Sales - Pré-relance J-3',
                'team_id' => $teams['Sales']->id,
                'definition_json' => [
                    'days' => [-3],
                    'actions' => ['email' => false, 'activity' => true],
                ],
            ],
        ];

        foreach ($workflowRows as $idx => $row) {
            $workflow = Workflow::query()->firstOrCreate(
                ['account_id' => $account->id, 'name' => $row['name']],
                [
                    'team_id' => $row['team_id'],
                    'type' => 'invoice_due_reminders',
                    'status' => 'active',
                    'version' => 1,
                    'active' => true,
                    'definition_json' => $row['definition_json'],
                ]
            );

            if ($idx === 0) {
                app(WorkflowRunService::class)->runTest($workflow, [
                    'mode' => 'execute',
                    'limit' => 20,
                    'triggered_by_type' => 'user',
                    'triggered_by_id' => (string) $users[4]->id,
                ]);
            }
        }
    }

    private function seedAgents(Account $account, array $teams, array $users): void
    {
        $scenarios = [
            [
                'name' => 'Sales Follow-up Assistant',
                'team' => 'Sales',
                'owner' => $users[1],
                'config' => [
                    'objective' => 'Push pending quotes and follow up leads.',
                    'actions' => [
                        [
                            'action_type' => 'send_email',
                            'payload_json' => ['subject' => 'Quote follow-up', 'body' => 'Any feedback on the quote?'],
                            'requires_approval' => true,
                        ],
                        [
                            'action_type' => 'create_task',
                            'payload_json' => ['title' => 'Call customer in 24h'],
                            'requires_approval' => true,
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Finance Collections Agent',
                'team' => 'Finance',
                'owner' => $users[4],
                'config' => [
                    'objective' => 'Manage overdue payment reminders.',
                    'actions' => [
                        [
                            'action_type' => 'send_email',
                            'payload_json' => ['subject' => 'Invoice overdue', 'body' => 'Please settle your overdue invoice.'],
                            'requires_approval' => true,
                        ],
                        [
                            'action_type' => 'create_task',
                            'payload_json' => ['title' => 'Escalate overdue account'],
                            'requires_approval' => true,
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Ops Workflow Guard',
                'team' => 'Operations',
                'owner' => $users[6],
                'config' => [
                    'objective' => 'Track automation incidents and notify team.',
                    'actions' => [
                        [
                            'action_type' => 'webhook',
                            'payload_json' => ['url' => 'https://hooks.example.test/ops', 'method' => 'POST'],
                            'requires_approval' => true,
                        ],
                    ],
                ],
            ],
        ];

        foreach ($scenarios as $idx => $scenario) {
            $owner = $scenario['owner'];
            $agent = Agent::query()->firstOrCreate(
                ['account_id' => $account->id, 'name' => $scenario['name']],
                [
                    'role' => 'assistant',
                    'scope_json' => ['entities' => ['quotes' => true, 'invoices' => true, 'deals' => true]],
                    'model_provider' => 'openai',
                    'model_name' => 'gpt-4o-mini',
                    'is_active' => true,
                    'created_by' => $owner->id,
                    'updated_by' => $owner->id,
                ]
            );

            $version = AgentConfigVersion::query()->firstOrCreate(
                ['agent_id' => $agent->id, 'version' => 1],
                [
                    'account_id' => $account->id,
                    'config_json' => $scenario['config'],
                    'created_by' => $owner->id,
                ]
            );
            if ($agent->current_config_version_id !== $version->id) {
                $agent->update(['current_config_version_id' => $version->id]);
            }

            $run = AgentRun::query()->firstOrCreate(
                ['agent_id' => $agent->id, 'idempotency_key' => 'demo-seed-run-'.$idx],
                [
                    'account_id' => $account->id,
                    'status' => 'success',
                    'trigger_type' => 'manual',
                    'cost_tokens' => 120 + ($idx * 40),
                    'started_at' => Carbon::now()->subMinutes(30 - ($idx * 5)),
                    'ended_at' => Carbon::now()->subMinutes(29 - ($idx * 5)),
                    'created_by' => $owner->id,
                ]
            );

            $actions = [
                ['status' => 'proposed', 'decision' => null],
                ['status' => 'approved', 'decision' => 'approved'],
                ['status' => 'executed', 'decision' => 'approved'],
                ['status' => 'rejected', 'decision' => 'rejected'],
            ];

            foreach ($actions as $actionIndex => $actionState) {
                $type = ['send_email', 'create_task', 'webhook', 'update_field'][$actionIndex % 4];
                $action = AgentAction::query()->firstOrCreate(
                    ['agent_id' => $agent->id, 'idempotency_key' => sprintf('demo-agent-%s-%d', $agent->id, $actionIndex)],
                    [
                        'run_id' => $run->id,
                        'account_id' => $account->id,
                        'status' => $actionState['status'],
                        'action_type' => $type,
                        'payload_json' => ['title' => 'Demo '.$type, 'note' => 'Seeded scenario'],
                        'requires_approval' => true,
                        'executed_at' => $actionState['status'] === 'executed' ? Carbon::now()->subMinutes(5) : null,
                        'execution_json' => $actionState['status'] === 'executed' ? ['status' => 'success'] : null,
                    ]
                );

                if ($actionState['decision']) {
                    AgentActionApproval::query()->firstOrCreate(
                        ['agent_action_id' => $action->id, 'decision' => $actionState['decision']],
                        [
                            'account_id' => $account->id,
                            'approved_by' => $owner->id,
                            'comment' => 'Seeded approval decision',
                            'decided_at' => Carbon::now()->subMinutes(10),
                        ]
                    );
                }
            }
        }
    }
}

