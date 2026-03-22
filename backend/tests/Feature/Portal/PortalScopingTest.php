<?php

namespace Tests\Feature\Portal;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\Portal\PortalSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalScopingTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoices_scoped_to_contact(): void
    {
        $account = Account::factory()->create();
        $c1 = Contact::factory()->for($account)->create(['portal_enabled' => true, 'email' => 'c1@example.test']);
        $c2 = Contact::factory()->for($account)->create(['portal_enabled' => true, 'email' => 'c2@example.test']);

        $i1 = Invoice::factory()->create(['account_id' => $account->id, 'contact_id' => $c1->id, 'total_ttc' => 10, 'balance_due' => 10]);
        $i2 = Invoice::factory()->create(['account_id' => $account->id, 'contact_id' => $c2->id, 'total_ttc' => 20, 'balance_due' => 20]);

        $session = PortalSession::query()->create(['account_id' => $account->id, 'contact_id' => $c1->id, 'ip' => '127.0.0.1', 'user_agent' => 'PHPUnit', 'last_used_at' => now(), 'expires_at' => now()->addHour()]);

        $resp = $this->getJson('/api/v1/portal/invoices', ['X-Portal-Token' => $session->id]);
        $resp->assertOk();
        $ids = collect($resp->json('data') ?? [])->pluck('id')->all();
        $this->assertContains($i1->id, $ids);
        $this->assertNotContains($i2->id, $ids);
    }

    public function test_quotes_scoped_to_contact(): void
    {
        $account = Account::factory()->create();
        $c1 = Contact::factory()->for($account)->create(['portal_enabled' => true]);
        $c2 = Contact::factory()->for($account)->create(['portal_enabled' => true]);

        $q1 = Quote::factory()->create(['account_id' => $account->id, 'contact_id' => $c1->id, 'total' => 10]);
        $q2 = Quote::factory()->create(['account_id' => $account->id, 'contact_id' => $c2->id, 'total' => 20]);

        $session = PortalSession::query()->create(['account_id' => $account->id, 'contact_id' => $c1->id, 'ip' => '127.0.0.1', 'user_agent' => 'PHPUnit', 'last_used_at' => now(), 'expires_at' => now()->addHour()]);

        $resp = $this->getJson('/api/v1/portal/quotes', ['X-Portal-Token' => $session->id]);
        $resp->assertOk();
        $ids = collect($resp->json('data') ?? [])->pluck('id')->all();
        $this->assertContains($q1->id, $ids);
        $this->assertNotContains($q2->id, $ids);
    }
}

