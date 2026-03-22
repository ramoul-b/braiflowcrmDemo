<?php

namespace Tests\Feature\Portal;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Portal\PortalInvite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PortalAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_and_login_and_me(): void
    {
        Mail::fake();

        $account = Account::factory()->create();
        $contact = Contact::factory()->for($account)->create([
            'portal_enabled' => true,
            'email' => 'portal.flow@example.test',
        ]);

        // Request magic link (in debug returns token)
        config()->set('app.debug', true);
        $req = $this->postJson('/api/v1/portal/auth/request', ['email' => $contact->email]);
        $req->assertOk();
        $token = (string) ($req->json('token') ?? '');
        if ($token === '') {
            /** @var PortalInvite $invite */
            $invite = PortalInvite::query()->latest('created_at')->firstOrFail();
            $token = $invite->token;
        }

        // Login with token
        $login = $this->getJson('/api/v1/portal/auth/login?token='.$token);
        $login->assertOk();
        $sessionToken = $login->json('data.token');
        $this->assertNotEmpty($sessionToken);

        // Call /portal/me with session token
        $me = $this->getJson('/api/v1/portal/me', [ 'X-Portal-Token' => $sessionToken ]);
        $me->assertOk()->assertJsonPath('data.email', $contact->email);
    }
}

