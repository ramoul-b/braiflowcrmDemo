<?php

namespace Tests\Feature\Portal;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Portal\PortalSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalPayIntent422Test extends TestCase
{
    use RefreshDatabase;

    public function test_pay_intent_returns_422_when_nothing_to_pay(): void
    {
        $account = Account::factory()->create();
        $contact = Contact::factory()->for($account)->create(['portal_enabled' => true]);
        $invoice = Invoice::factory()->create([
            'account_id' => $account->id,
            'contact_id' => $contact->id,
            'status' => 'sent',
            'currency' => 'EUR',
            'total_ttc' => 100,
            'balance_due' => 0, // nothing to pay
        ]);

        $session = PortalSession::query()->create([
            'account_id' => $account->id,
            'contact_id' => $contact->id,
            'ip' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'last_used_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        $resp = $this->postJson("/api/v1/portal/invoices/{$invoice->id}/pay-intent", [], [ 'X-Portal-Token' => $session->id ]);
        $resp->assertStatus(422);
    }
}

