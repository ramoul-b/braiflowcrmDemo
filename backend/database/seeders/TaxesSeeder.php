<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Tax;
use Illuminate\Database\Seeder;

class TaxesSeeder extends Seeder
{
    public function run(): void
    {
        // Target account by env override, or use first
        $accountId = (string) (env('SEED_ACCOUNT_ID') ?? '');
        $account = $accountId !== ''
            ? Account::query()->find($accountId)
            : Account::query()->first();
        if (! $account) {
            $account = Account::factory()->create(['name' => 'Demo Co', 'currency' => 'EUR', 'locale' => 'fr']);
        }

        // Common VAT set (idempotent per account)
        Tax::query()->firstOrCreate(
            ['account_id' => $account->id, 'code' => 'TVA0'],
            ['name' => 'TVA 0%', 'rate' => 0, 'active' => true]
        );
        Tax::query()->firstOrCreate(
            ['account_id' => $account->id, 'code' => 'TVA10'],
            ['name' => 'TVA 10%', 'rate' => 10, 'active' => true]
        );
        Tax::query()->firstOrCreate(
            ['account_id' => $account->id, 'code' => 'TVA20'],
            ['name' => 'TVA 20%', 'rate' => 20, 'active' => true]
        );
    }
}
