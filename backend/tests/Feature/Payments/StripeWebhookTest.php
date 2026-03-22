<?php

namespace Tests\Feature\Payments;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOwnerUser(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($user);
        return [$account, $team, $user];
    }

    public function test_webhook_marks_invoice_paid_on_success(): void
    {
        config()->set('invoices.stripe.webhook_secret', 'whsec_test');

        [$account, $team, $user] = $this->makeOwnerUser();
        // Create invoice with 100 EUR (no tax)
        $resInv = $this->postJson('/api/v1/invoices', [
            'currency' => 'EUR',
            'lines' => [
                ['description' => 'Item', 'qty' => 1, 'unit_price' => 100, 'tax_rate' => 0],
            ],
        ]);
        $resInv->assertCreated();
        $invoiceId = $resInv->json('data.id');
        $total = (float) $resInv->json('data.total_ttc');
        $this->assertEquals(100.0, $total);

        // Build Stripe-like event
        $payload = json_encode([
            'id' => 'evt_test_123',
            'type' => 'payment_intent.succeeded',
            'data' => [
                'object' => [
                    'id' => 'pi_test_123',
                    'amount_received' => 10000, // cents
                    'currency' => 'eur',
                    'metadata' => [
                        'invoice_id' => $invoiceId,
                        'account_id' => (string) $account->id,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $timestamp = (string) time();
        $signedPayload = $timestamp.'.'.$payload;
        $signature = hash_hmac('sha256', $signedPayload, 'whsec_test');
        $header = 't='.$timestamp.',v1='.$signature;

        $res = $this->call('POST', '/api/v1/public/webhooks/stripe', [], [], [], [
            'HTTP_Stripe-Signature' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $this->assertEquals(200, $res->getStatusCode());

        // Fetch invoice; expect paid and zero balance
        $show = $this->getJson("/api/v1/invoices/{$invoiceId}");
        $show->assertOk();
        $this->assertEquals(0.0, (float) $show->json('data.balance_due'));
        $this->assertEquals('paid', $show->json('data.status'));
    }
}
