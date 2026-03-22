<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Quote>
 */
class QuoteFactory extends Factory
{
    public function definition(): array
    {
        $account = Account::factory();
        $team = Team::factory()->for($account, 'account');
        return [
            'account_id' => $account,
            'team_id' => $team,
            'owner_id' => User::factory()->for($account)->for($team),
            'number' => 'Q-'.date('Y').'-'.str_pad((string) fake()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'status' => 'draft',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'currency' => 'EUR',
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
            'billing_json' => null,
            'shipping_json' => null,
            'notes' => null,
            'terms' => null,
            'deal_id' => null,
            'custom_json' => null,
            'pdf_path' => null,
        ];
    }
}

