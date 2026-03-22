<?php

namespace Database\Seeders;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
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
use App\Services\CreditNoteNumberingService;
use App\Services\InvoiceNumberingService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\PdfService;
use App\Services\QuoteNumberingService;
use App\Services\QuoteTotalsService;
use App\Services\WorkflowEngine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class FullScenarioBadrSeeder extends Seeder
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

        $pipeline = Pipeline::query()->firstOrCreate([
            'account_id' => $account->id,
            'name' => 'Default',
        ], [
            'team_id' => $team->id,
        ]);

        $stageNames = ['New','Contacted','Qualified','Proposal','Negotiation','Won','Lost'];
        if ($pipeline->stages()->count() === 0) {
            foreach ($stageNames as $i => $name) {
                Stage::query()->create([
                    'account_id' => $account->id,
                    'pipeline_id' => $pipeline->id,
                    'name' => $name,
                    'position' => $i,
                ]);
            }
        }
        $stages = $pipeline->stages()->orderBy('position')->get();

        $companiesData = [
            ['name' => 'ACME Europe', 'domain' => 'acme-europe.demo', 'website' => 'https://acme-europe.demo'],
            ['name' => 'Globex France', 'domain' => 'globex-fr.demo', 'website' => 'https://globex-fr.demo'],
            ['name' => 'Initech', 'domain' => 'initech.demo', 'website' => 'https://initech.demo'],
            ['name' => 'Umbrella Corp', 'domain' => 'umbrella.demo', 'website' => 'https://umbrella.demo'],
            ['name' => 'Wayne Enterprises', 'domain' => 'wayne.demo', 'website' => 'https://wayne.demo'],
        ];

        $companies = collect($companiesData)->map(function ($c) use ($account, $team, $user) {
            return Company::query()->firstOrCreate(
                ['account_id' => $account->id, 'domain' => $c['domain']],
                [
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'name' => $c['name'],
                    'website' => $c['website'],
                    'custom_fields' => ['segment' => 'scenario'],
                    'it_vat_number' => '01234567890',
                    'it_tax_code' => 'RSSMRA80A01H501U',
                    'it_pec_email' => 'demo.pec@example.it',
                    'it_sdi_code' => 'ABCDEF0',
                    'it_regime' => 'RF01',
                    'it_split_payment' => false,
                    'it_reverse_charge' => false,
                    'it_bollo_auto' => false,
                ]
            );
        });

        $contactsData = [
            ['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@acme-europe.demo'],
            ['first_name' => 'Alan', 'last_name' => 'Turing', 'email' => 'alan@globex-fr.demo'],
            ['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace@initech.demo'],
            ['first_name' => 'Linus', 'last_name' => 'Torvalds', 'email' => 'linus@umbrella.demo'],
            ['first_name' => 'Katherine', 'last_name' => 'Johnson', 'email' => 'katherine@wayne.demo'],
            ['first_name' => 'Margaret', 'last_name' => 'Hamilton', 'email' => 'margaret@acme-europe.demo'],
        ];

        $contacts = collect($contactsData)->map(function ($c) use ($account, $team, $user, $companies) {
            $company = $companies->random();
            $contact = Contact::query()->firstOrCreate(
                ['account_id' => $account->id, 'email' => $c['email']],
                [
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'first_name' => $c['first_name'],
                    'last_name' => $c['last_name'],
                    'phone' => '+331'.str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT),
                    'company_id' => $company->id,
                    'custom_fields' => ['priority' => 'warm'],
                ]
            );
            $company->contacts()->syncWithoutDetaching([$contact->getKey()]);
            return $contact;
        });

        $leadNames = ['Nouveau prospect', 'Renouvellement', 'Upsell Q1', 'Inbound demo', 'Outbound ciblé'];
        foreach ($leadNames as $i => $name) {
            Lead::query()->firstOrCreate([
                'account_id' => $account->id,
                'name' => $name,
            ], [
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'status' => ['new', 'contacted', 'qualified'][min($i, 2)],
                'source' => $i % 2 === 0 ? 'inbound' : 'outbound',
                'score' => 60 + ($i * 5),
                'amount' => 15000 + ($i * 2000),
                'currency' => 'EUR',
                'expected_close_date' => now()->addDays(10 + $i)->toDateString(),
                'custom_fields' => ['note' => 'scenario'],
            ]);
        }

        $dealSamples = [
            'Site vitrine', 'Refonte e-commerce', 'Migration CRM', 'Intégration ERP', 'Campagne Marketing',
        ];
        foreach ($dealSamples as $i => $name) {
            $company = $companies->get($i % $companies->count());
            $contact = $contacts->get($i % $contacts->count());
            $stage = $stages->get($i % $stages->count());
            Deal::query()->firstOrCreate([
                'account_id' => $account->id,
                'name' => $name.' — '.$company->name,
            ], [
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'pipeline_id' => $pipeline->id,
                'stage_id' => $stage->id,
                'company_id' => $company->id,
                'contact_id' => $contact->id,
                'status' => 'open',
                'position' => 0,
                'amount' => 10000 + ($i * 3500),
                'currency' => 'EUR',
            ]);
        }

        $tax20 = Tax::query()->firstOrCreate(['account_id' => $account->id, 'code' => 'TVA20'], ['name' => 'TVA 20%', 'rate' => 20, 'active' => true]);
        $tax10 = Tax::query()->firstOrCreate(['account_id' => $account->id, 'code' => 'TVA10'], ['name' => 'TVA 10%', 'rate' => 10, 'active' => true]);
        $tax0 = Tax::query()->firstOrCreate(['account_id' => $account->id, 'code' => 'TVA0'], ['name' => 'TVA 0%', 'rate' => 0, 'active' => true]);

        $products = collect();
        for ($i = 1; $i <= 6; $i++) {
            $products->push(Product::query()->firstOrCreate([
                'account_id' => $account->id,
                'sku' => 'SKU-SC-'.$i,
            ], [
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'name' => 'Produit scénario '.$i,
                'unit_price' => 50 + ($i * 25),
                'currency' => 'EUR',
                'tax_id' => [$tax20->id, $tax10->id, $tax0->id][($i - 1) % 3],
                'active' => true,
            ]));
        }

        $quoteTotals = app(QuoteTotalsService::class);
        $quoteNumbering = app(QuoteNumberingService::class);
        $pdf = app(PdfService::class);

        $quoteStatuses = ['draft', 'sent', 'accepted', 'declined', 'accepted', 'sent'];
        $quotes = collect();

        for ($i = 0; $i < count($quoteStatuses); $i++) {
            $company = $companies->get($i % $companies->count());
            $contact = $contacts->get($i % $contacts->count());
            $quote = Quote::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'number' => $quoteNumbering->nextNumber($account->id),
                'status' => $quoteStatuses[$i],
                'issue_date' => now()->subDays(5 + $i)->toDateString(),
                'due_date' => now()->addDays(10 + $i)->toDateString(),
                'currency' => 'EUR',
                'company_id' => $company->id,
                'contact_id' => $contact->id,
                'notes' => 'Devis scénario '.$i,
                'billing_json' => [
                    'address_line1' => 'Via Roma 1',
                    'postal_code' => '00100',
                    'city' => 'Roma',
                    'country' => 'IT',
                ],
            ]);

            for ($li = 0; $li < 3; $li++) {
                $p = $products->random();
                QuoteLine::query()->create([
                    'quote_id' => $quote->id,
                    'product_id' => $p->id,
                    'description' => $p->name,
                    'quantity' => 1 + $li,
                    'unit_price' => $p->unit_price,
                    'discount_type' => 'none',
                    'discount_value' => 0,
                    'tax_id' => $p->tax_id,
                    'position' => $li,
                ]);
            }

            $quoteTotals->recalc($quote);
            if (in_array($quote->status, ['sent','accepted','declined'], true)) {
                $pdf->renderQuote($quote->fresh());
            }
            $quotes->push($quote->fresh());
        }

        $acceptedQuote = $quotes->firstWhere('status', 'accepted');
        if ($acceptedQuote) {
            $acceptedQuote->load(['lines.tax']);
            $lines = [];
            foreach ($acceptedQuote->lines as $idx => $line) {
                $qty = max(0.0, (float) $line->quantity);
                $unit = (float) $line->unit_price;
                $rate = $line->tax?->rate !== null ? (float) $line->tax->rate : 0.0;
                $lines[] = [
                    'product_id' => $line->product_id,
                    'description' => $line->description,
                    'qty' => $qty,
                    'unit_price' => $unit,
                    'tax_rate' => max(0.0, $rate),
                    'position' => $idx,
                ];
            }

            $invoiceService = app(InvoiceService::class);
            $invoiceNumbering = app(InvoiceNumberingService::class);
            $invoice = $invoiceService->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'quote_id' => $acceptedQuote->id,
                'currency' => $acceptedQuote->currency,
                'status' => 'draft',
                'due_date' => $acceptedQuote->due_date,
                'sequence_number' => $invoiceNumbering->nextSequence($account->id),
                'lines' => $lines,
            ]);
            $invoice->balance_due = $invoice->total_ttc;
            $invoice->save();
        }

        $invoiceService = app(InvoiceService::class);
        $payments = app(PaymentService::class);
        $cnNumbers = app(CreditNoteNumberingService::class);

        $invoiceStatuses = ['draft','sent','sent','overdue','paid'];
        for ($i = 0; $i < count($invoiceStatuses); $i++) {
            $company = $companies->get($i % $companies->count());
            $contact = $contacts->get($i % $contacts->count());
            $lines = [];
            for ($li = 0; $li < 2; $li++) {
                $p = $products->random();
                $lines[] = [
                    'product_id' => $p->id,
                    'description' => $p->name,
                    'qty' => 1 + $li,
                    'unit_price' => $p->unit_price,
                    'tax_rate' => 20,
                    'position' => $li,
                ];
            }

            $invoice = $invoiceService->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'currency' => 'EUR',
                'status' => $invoiceStatuses[$i],
                'due_date' => now()->addDays($i - 2)->toDateString(),
                'sequence_number' => app(InvoiceNumberingService::class)->nextSequence($account->id),
                'lines' => $lines,
            ]);

            if (in_array($invoice->status, ['sent','overdue','paid'], true)) {
                $payments->create($invoice, ['amount' => round((float) $invoice->total_ttc * 0.5, 2), 'method' => 'transfer', 'paid_at' => now()->toDateString()]);
            }

            if ($i === 3) {
                $data = [
                    'id' => (string) Str::ulid(),
                    'account_id' => $account->id,
                    'invoice_id' => $invoice->id,
                    'total' => round((float) $invoice->total_ttc * 0.1, 2),
                    'reason' => 'Geste commercial',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('credit_notes', 'team_id')) {
                    $data['team_id'] = $team->id;
                }
                if (Schema::hasColumn('credit_notes', 'sequence_number')) {
                    $data['sequence_number'] = $cnNumbers->nextSequence($account->id);
                } elseif (Schema::hasColumn('credit_notes', 'number')) {
                    $data['number'] = (string) $cnNumbers->nextSequence($account->id);
                }
                if (Schema::hasColumn('credit_notes', 'status')) {
                    $data['status'] = 'issued';
                }
                if (Schema::hasColumn('credit_notes', 'currency')) {
                    $data['currency'] = $invoice->currency;
                }
                DB::table('credit_notes')->insert($data);
                $invoiceService->recalc($invoice->fresh());
            }

        }

        $wf = Workflow::query()->firstOrCreate([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'type' => 'invoice_due_reminders',
            'name' => 'Relances factures scénario',
        ], [
            'active' => true,
            'definition_json' => ['days' => [-3, 3, 15], 'actions' => ['email' => true, 'activity' => true]],
        ]);

        app(WorkflowEngine::class)->run($wf, ['simulate' => true]);
    }
}
