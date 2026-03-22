<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Team;
use App\Models\User;
use App\Services\PdfService;
use App\Services\QuoteNumberingService;
use App\Services\QuoteTotalsService;
use Illuminate\Database\Seeder;

class QuotesSeeder extends Seeder
{
    public function run(): void
    {
        $accountId = (string) (env('SEED_ACCOUNT_ID') ?? '');
        $teamId = (string) (env('SEED_TEAM_ID') ?? '');
        $userId = (string) (env('SEED_USER_ID') ?? '');

        $account = $accountId !== ''
            ? Account::query()->find($accountId)
            : Account::query()->first();
        if (! $account) {
            $account = Account::factory()->create(['name' => 'Demo Co', 'currency' => 'EUR', 'locale' => 'fr']);
        }
        $team = $teamId !== ''
            ? Team::query()->whereKey($teamId)->where('account_id', $account->id)->first()
            : ($account->teams()->where('is_default', true)->first() ?? $account->teams()->first());
        if (! $team) {
            $team = Team::factory()->default()->for($account)->create(['name' => 'Sales']);
        }
        $user = $userId !== ''
            ? User::query()->whereKey((int) $userId)->where('account_id', $account->id)->first()
            : $account->users()->first();
        if (! $user) {
            $user = User::factory()->for($account)->for($team)->create(['name' => 'Demo Owner']);
        }

        // Ensure catalog exists
        if (Product::query()->where('account_id', $account->id)->count() < 5) {
            $this->call(ProductsSeeder::class);
        }

        $products = Product::query()->where('account_id', $account->id)->get();
        if ($products->isEmpty()) {
            return;
        }

        // Minimal companies/contacts for demo
        if (Company::query()->where('account_id', $account->id)->count() < 3) {
            for ($i = 0; $i < 3; $i++) {
                Company::factory()->create(['account_id' => $account->id]);
            }
        }
        if (Contact::query()->where('account_id', $account->id)->count() < 3) {
            for ($i = 0; $i < 3; $i++) {
                Contact::factory()->create(['account_id' => $account->id, 'team_id' => $team->id, 'owner_id' => $user->id]);
            }
        }

        $companies = Company::query()->where('account_id', $account->id)->get();
        $contacts = Contact::query()->where('account_id', $account->id)->get();

        $totals = app(QuoteTotalsService::class);
        $numbering = app(QuoteNumberingService::class);
        $pdf = app(PdfService::class);

        $statuses = ['draft', 'draft', 'sent', 'accepted', 'declined'];
        $existing = Quote::query()->where('account_id', $account->id)->count();
        $toCreate = max(8, 8 - $existing);

        for ($i = 0; $i < $toCreate; $i++) {
            $company = $companies->random();
            $contact = $contacts->random();
            $status = $statuses[$i % count($statuses)];

            $quote = Quote::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'number' => $numbering->nextNumber($account->id),
                'status' => $status,
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(15)->toDateString(),
                'currency' => $account->currency ?? 'EUR',
                'company_id' => $company->id,
                'contact_id' => $contact->id,
                'notes' => null,
            ]);

            $lineCount = random_int(2, 4);
            for ($li = 0; $li < $lineCount; $li++) {
                $p = $products->random();
                QuoteLine::query()->create([
                    'quote_id' => $quote->id,
                    'product_id' => $p->id,
                    'description' => $p->name,
                    'quantity' => random_int(1, 3),
                    'unit_price' => $p->unit_price,
                    'discount_type' => 'none',
                    'discount_value' => 0,
                    'tax_id' => $p->tax_id,
                    'position' => $li,
                ]);
            }

            $totals->recalc($quote);

            if (in_array($status, ['sent', 'accepted', 'declined'], true)) {
                $pdf->renderQuote($quote->fresh());
            }
        }
    }
}
