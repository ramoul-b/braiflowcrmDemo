<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Activity;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Product;
use App\Models\Team;
use App\Models\User;
use App\Models\Workflow;
use App\Services\CreditNoteNumberingService;
use App\Services\InvoiceNumberingService;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\PdfService;
use App\Services\WorkflowEngine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class Sprint4DemoSeeder extends Seeder
{
    /**
     * @param array{account_id?:string|null,team_id?:string|null,user_id?:int|null,invoices?:int|null,payments?:bool|null,credits?:bool|null,pdf?:bool|null,workflows?:bool|null,simulate?:bool|null} $params
     */
    public function run(array $params = []): void
    {
        $account = isset($params['account_id'])
            ? Account::query()->find($params['account_id'])
            : Account::query()->first();
        if (! $account) {
            // Fallback: create a small tenant
            $account = Account::query()->create([
                'name' => 'Demo Co', 'locale' => 'fr', 'currency' => 'EUR', 'timezone' => 'Europe/Paris', 'plan' => 'standard', 'features' => ['packs' => ['base']],
            ]);
        }

        $team = isset($params['team_id'])
            ? Team::query()->whereKey($params['team_id'])->where('account_id', $account->id)->first()
            : ($account->teams()->where('is_default', true)->first() ?? $account->teams()->first());
        if (! $team) {
            $team = Team::query()->create(['account_id' => $account->id, 'name' => 'Sales', 'is_default' => true]);
        }

        $user = isset($params['user_id'])
            ? User::query()->whereKey($params['user_id'])->where('account_id', $account->id)->first()
            : $account->users()->first();
        if (! $user) {
            $user = User::query()->create([
                'name' => 'Jane Doe', 'email' => 'jane.demo@example.com', 'password' => bcrypt('password'), 'account_id' => $account->id, 'team_id' => $team->id,
            ]);
        }

        // Ensure some products exist
        if (\App\Models\Product::query()->where('account_id', $account->id)->count() < 3) {
            for ($i = 1; $i <= 3; $i++) {
                Product::query()->create([
                    'id' => (string) Str::ulid(),
                    'account_id' => $account->id,
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'sku' => 'SKU-DEMO-'.$i,
                    'name' => 'Produit '.$i,
                    'unit_price' => 50 + $i * 25,
                    'currency' => 'EUR',
                    'tax_id' => null,
                    'active' => true,
                    'custom_json' => null,
                ]);
            }
        }

        $products = Product::query()->where('account_id', $account->id)->take(10)->get();

        $invoiceCount = max(1, (int) ($params['invoices'] ?? 10));
        $withPayments = (bool) ($params['payments'] ?? true);
        $withCredits = (bool) ($params['credits'] ?? true);
        $withPdf = (bool) ($params['pdf'] ?? true);

        /** @var InvoiceNumberingService $numbers */
        $numbers = app(InvoiceNumberingService::class);
        /** @var InvoiceService $invoices */
        $invoices = app(InvoiceService::class);
        /** @var PaymentService $payments */
        $payments = app(PaymentService::class);
        /** @var PdfService $pdf */
        $pdf = app(PdfService::class);
        /** @var CreditNoteNumberingService $cnNumbers */
        $cnNumbers = app(CreditNoteNumberingService::class);

        for ($i = 0; $i < $invoiceCount; $i++) {
            $lines = [];
            $lineCount = rand(1, 4);
            for ($j = 0; $j < $lineCount; $j++) {
                $p = $products->random();
                $qty = rand(1, 5);
                $lines[] = [
                    'product_id' => $p->id,
                    'description' => $p->name,
                    'qty' => $qty,
                    'unit_price' => (float) $p->unit_price,
                    'tax_rate' => rand(0, 1) ? 20 : 0,
                    'position' => $j,
                ];
            }

            $status = ['draft','sent','sent','sent','overdue','paid'][rand(0,5)];
            $due = now()->addDays(rand(-10, 20))->toDateString();

            $payload = [
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'currency' => 'EUR',
                'status' => $status,
                'due_date' => $due,
                'sequence_number' => $numbers->nextSequence($account->id),
                'lines' => $lines,
            ];
            $inv = $invoices->create($payload);

            // Attach a demo Quote with Company/Contact and Italy fields to showcase FPA
            try {
                $company = Company::query()->create([
                    'id' => (string) Str::ulid(),
                    'account_id' => $account->id,
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'name' => 'Cliente Demo '.($i+1),
                    'domain' => null,
                    'website' => null,
                    'notes' => null,
                    // Italy demo fields
                    'it_vat_number' => '01234567890',
                    'it_tax_code' => 'RSSMRA80A01H501U',
                    'it_pec_email' => 'demo.pec@example.it',
                    'it_sdi_code' => 'ABCDEF0',
                    'it_regime' => 'RF01',
                    'it_split_payment' => false,
                    'it_reverse_charge' => false,
                    'it_bollo_auto' => ($i % 7) === 0, // occasionally add bollo
                ]);
                $contact = Contact::query()->create([
                    'id' => (string) Str::ulid(),
                    'account_id' => $account->id,
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'first_name' => 'Mario',
                    'last_name' => 'Rossi',
                    'email' => 'mario.rossi@example.com',
                    'phone' => '+39061234567',
                    'company_id' => $company->id,
                ]);
                $quote = Quote::query()->create([
                    'id' => (string) Str::ulid(),
                    'account_id' => $account->id,
                    'team_id' => $team->id,
                    'owner_id' => $user->id,
                    'number' => 'Q-'.str_pad((string) ($i+1), 4, '0', STR_PAD_LEFT),
                    'status' => 'accepted',
                    'currency' => 'EUR',
                    'company_id' => $company->id,
                    'contact_id' => $contact->id,
                    'billing_json' => [
                        'address_line1' => 'Via Roma 1',
                        'postal_code' => '00100',
                        'city' => 'Roma',
                        'country' => 'IT',
                    ],
                ]);
                // minimal line consistent with invoice
                QuoteLine::query()->create([
                    'quote_id' => $quote->id,
                    'description' => 'Servizio demo',
                    'quantity' => 1,
                    'unit_price' => 100,
                    'tax_id' => null,
                    'position' => 0,
                ]);
                $inv->quote_id = $quote->id;
                $inv->save();
            } catch (\Throwable $e) {
                // keep seeding even if quote/company fails
            }

            if ($withPayments && in_array($inv->status, ['sent','overdue','paid'], true)) {
                $target = (float) $inv->total_ttc;
                $paid = rand(0, 1) ? $target : round($target * 0.5, 2);
                if ($paid > 0) {
                    $payments->create($inv, ['amount' => $paid, 'method' => 'transfer', 'paid_at' => now()->toDateString()]);
                }
            }

            if ($withCredits && rand(0, 3) === 1) {
                // Be schema-compatible even if another migration variant exists
                $data = [
                    'id' => (string) Str::ulid(),
                    'account_id' => $account->id,
                    'invoice_id' => $inv->id,
                    'total' => round((float) $inv->total_ttc * 0.1, 2),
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
                    $data['currency'] = $inv->currency;
                }

                DB::table('credit_notes')->insert($data);
                $invoices->recalc($inv);
            }

            if ($withPdf && rand(0,1)) {
                $pdf->renderInvoice($inv);
            }
        }

        // Workflow demo
        if ($params['workflows'] ?? true) {
            $wf = Workflow::query()->firstOrCreate([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'type' => 'invoice_due_reminders',
                'name' => 'Relances factures démo',
            ], [
                'active' => true,
                'definition_json' => ['days' => [-3, 3, 15], 'actions' => ['email' => true, 'activity' => true]],
            ]);

            if ($params['simulate'] ?? true) {
                app(WorkflowEngine::class)->run($wf, ['simulate' => true]);
            }
        }
    }
}
