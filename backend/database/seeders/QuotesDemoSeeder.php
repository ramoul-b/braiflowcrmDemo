<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Tax;
use App\Models\Team;
use App\Models\User;
use App\Services\PdfService;
use App\Services\QuoteNumberingService;
use App\Services\QuoteTotalsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class QuotesDemoSeeder extends Seeder
{
    /**
     * Seed demo data for Quotes module (taxes, products, quotes + lines) for a given account/team.
     *
     * @param array{account_id?:string|null,team_id?:string|null,user_id?:int|null,quotes?:int,products?:int,companies?:int,contacts?:int} $params
     */
    public function run(array $params = []): void
    {
        $account = isset($params['account_id'])
            ? Account::query()->find($params['account_id'])
            : Account::query()->first();

        if (! $account) {
            $account = Account::factory()->create(['name' => 'Demo Co', 'currency' => 'EUR', 'locale' => 'fr']);
        }

        $team = isset($params['team_id'])
            ? Team::query()->whereKey($params['team_id'])->where('account_id', $account->id)->first()
            : ($account->teams()->where('is_default', true)->first() ?? $account->teams()->first());

        if (! $team) {
            $team = Team::factory()->default()->for($account)->create(['name' => 'Sales']);
        }

        $user = isset($params['user_id'])
            ? User::query()->find($params['user_id'])
            : $account->users()->first();
        if (! $user) {
            $user = User::factory()->for($account)->for($team)->create(['name' => 'Demo Owner']);
        }

        $quotesCount = (int) ($params['quotes'] ?? 10);
        $productsCount = (int) ($params['products'] ?? 8);
        $companiesCount = (int) ($params['companies'] ?? 5);
        $contactsCount = (int) ($params['contacts'] ?? 5);

        // Taxes (ensure common set exists per account)
        $tax20 = Tax::query()->firstOrCreate(['account_id' => $account->id, 'code' => 'TVA20'], ['name' => 'TVA 20%', 'rate' => 20, 'active' => true]);
        $tax10 = Tax::query()->firstOrCreate(['account_id' => $account->id, 'code' => 'TVA10'], ['name' => 'TVA 10%', 'rate' => 10, 'active' => true]);
        $tax0 = Tax::query()->firstOrCreate(['account_id' => $account->id, 'code' => 'TVA0'], ['name' => 'TVA 0%', 'rate' => 0, 'active' => true]);

        // Products
        $products = collect();
        for ($i = 0; $i < $productsCount; $i++) {
            $products->push(Product::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'sku' => 'SKU-'.strtoupper(Str::random(5)).$i,
                'name' => 'Produit '.($i + 1),
                'unit_price' => fake()->randomFloat(2, 19, 299),
                'currency' => $account->currency ?? 'EUR',
                'tax_id' => [null, $tax0->id, $tax10->id, $tax20->id][array_rand([0, 1, 2, 3])],
                'active' => true,
            ]));
        }

        // Companies & Contacts
        $companies = collect();
        for ($i = 0; $i < $companiesCount; $i++) {
            $companies->push(\Database\Factories\CompanyFactory::new()->create(['account_id' => $account->id]));
        }

        $contacts = collect();
        for ($i = 0; $i < $contactsCount; $i++) {
            $contacts->push(\Database\Factories\ContactFactory::new()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'company_id' => $companies->random()->id,
            ]));
        }

        // Quotes with lines
        $totals = app(QuoteTotalsService::class);
        $numbering = app(QuoteNumberingService::class);
        $pdf = app(PdfService::class);

        $statuses = ['draft', 'draft', 'draft', 'draft', 'draft', 'draft', 'sent', 'sent', 'accepted', 'declined'];

        for ($i = 0; $i < $quotesCount; $i++) {
            $status = $statuses[$i % count($statuses)];
            $company = $companies->random();
            $contact = $contacts->random();

            $quote = Quote::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'number' => $numbering->nextNumber($account->id),
                'status' => $status,
                'issue_date' => now()->subDays(fake()->numberBetween(0, 30))->toDateString(),
                'due_date' => now()->addDays(fake()->numberBetween(7, 30))->toDateString(),
                'currency' => $account->currency ?? 'EUR',
                'company_id' => $company->id,
                'contact_id' => $contact->id,
                'notes' => fake()->optional()->sentence(6),
            ]);

            $lineCount = fake()->numberBetween(2, 5);
            for ($li = 0; $li < $lineCount; $li++) {
                $p = $products->random();
                QuoteLine::query()->create([
                    'quote_id' => $quote->id,
                    'product_id' => $p->id,
                    'description' => $p->name,
                    'quantity' => fake()->randomFloat(3, 1, 3),
                    'unit_price' => $p->unit_price,
                    'discount_type' => fake()->randomElement(['none','none','none','amount','percent']),
                    'discount_value' => fake()->randomElement([0, 0, 5, 10, 15]),
                    'tax_id' => $p->tax_id,
                    'position' => $li,
                ]);
            }

            $totals->recalc($quote);

            if (in_array($status, ['sent','accepted','declined'], true)) {
                $pdf->renderQuote($quote->fresh());
            }
        }
    }
}

