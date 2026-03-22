<?php

namespace Tests\Feature\Portal;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Portal\PortalSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalSessionExpiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_session_is_rejected(): void
    {
        $account = Account::factory()->create();
        $contact = Contact::factory()->for($account)->create(['portal_enabled' => true]);
        $session = PortalSession::query()->create([
            'account_id' => $account->id,
            'contact_id' => $contact->id,
            'ip' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'last_used_at' => now()->subHour(),
            'expires_at' => now()->subMinute(),
        ]);

        $resp = $this->getJson('/api/v1/portal/me', ['X-Portal-Token' => $session->id]);
        $resp->assertStatus(401);
    }
}

