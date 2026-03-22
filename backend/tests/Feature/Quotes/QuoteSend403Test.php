<?php

namespace Tests\Feature\Quotes;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Quote;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuoteSend403Test extends TestCase
{
    use RefreshDatabase;

    public function test_send_quote_forbidden_without_permission(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();

        // Seed roles/permissions but do NOT grant quotes.send to user
        app(SyncAccountRoles::class)($account, $team);
        Sanctum::actingAs($user);

        $quote = Quote::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
        ]);

        $res = $this->postJson("/api/v1/quotes/{$quote->id}/send", [
            'to' => 'client@example.com',
        ]);

        $res->assertForbidden();
    }
}
