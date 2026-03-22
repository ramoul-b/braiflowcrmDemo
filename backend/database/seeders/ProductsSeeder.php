<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Product;
use App\Models\Tax;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductsSeeder extends Seeder
{
    /**
     * Seed a small catalog of products for the first account/team/user.
     */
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

        // Ensure some taxes exist
        $taxes = Tax::query()->where('account_id', $account->id)->pluck('id')->all();
        if (count($taxes) === 0) {
            $this->call(TaxesSeeder::class);
            $taxes = Tax::query()->where('account_id', $account->id)->pluck('id')->all();
        }

        // Create products if catalog is empty
        if (Product::query()->where('account_id', $account->id)->count() >= 10) {
            return;
        }

        for ($i = 0; $i < 10; $i++) {
            Product::query()->create([
                'account_id' => $account->id,
                'team_id' => $team->id,
                'owner_id' => $user->id,
                'sku' => 'SKU-'.strtoupper(Str::random(5)).$i,
                'name' => 'Produit '.($i + 1),
                'unit_price' => fake()->randomFloat(2, 9, 299),
                'currency' => $account->currency ?? 'EUR',
                'tax_id' => count($taxes) ? $taxes[array_rand($taxes)] : null,
                'active' => true,
            ]);
        }
    }
}
