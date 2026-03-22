<?php

namespace Tests\Feature\Portal;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Portal\PortalSession;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalInvoicePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_invoice_pdf_binary_response(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();

        $contact = Contact::factory()->for($account)->for($team)->create([
            'portal_enabled' => true,
            'email' => 'portal@example.test',
        ]);

        $invoice = Invoice::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'contact_id' => $contact->id,
            'status' => 'sent',
            'total_ttc' => 100,
            'balance_due' => 100,
            'currency' => 'EUR',
            'pdf_path' => null,
        ]);

        $session = PortalSession::query()->create([
            'account_id' => $account->id,
            'contact_id' => $contact->id,
            'ip' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'last_used_at' => now(),
        ]);

        $resp = $this->get("/api/v1/portal/invoices/{$invoice->id}/pdf", [
            'X-Portal-Token' => $session->id,
        ]);

        $resp->assertOk();
        $this->assertTrue(str_starts_with(strtolower($resp->headers->get('content-type') ?? ''), 'application/pdf'));
    }
}

