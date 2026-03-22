<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->create();
        $owner = User::factory()->for($account)->for($team)->create();

        $seq = (int) fake()->unique()->numberBetween(1, 100000);

        return [
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $owner->id,
            'sequence_number' => $seq,
            'status' => 'draft',
            'due_date' => null,
            'balance_due' => 0,
            'total_ht' => 0,
            'total_ttc' => 0,
            'currency' => 'EUR',
            'pdf_path' => null,
        ];
    }
}

