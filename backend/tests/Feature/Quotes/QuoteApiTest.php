<?php

namespace Tests\Feature\Quotes;

use App\Actions\Tenant\SyncAccountRoles;
use App\Mail\QuotePdfMail;
use App\Models\Account;
use App\Models\Quote;
use App\Models\Team;
use App\Models\User;
use App\Services\QuotePublicLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class QuoteApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingOwner(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->default()->for($account)->create();
        $user = User::factory()->for($account)->for($team)->create(['password' => Hash::make('password')]);

        app(SyncAccountRoles::class)($account, $team);
        $reg = app(PermissionRegistrar::class);
        $reg->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $reg->setPermissionsTeamId(null);

        $this->actingAs($user);
        return [$account, $team, $user];
    }

    public function test_create_with_lines_totals_and_pdf_and_send_with_approval(): void
    {
        [$account, $team, $user] = $this->actingOwner();

        // Create a quote with two lines and a discount forcing approval
        $payload = [
            'currency' => 'EUR',
            'lines' => [
                ['description' => 'Item A', 'quantity' => 1, 'unit_price' => 100, 'discount_type' => 'amount', 'discount_value' => 60],
                ['description' => 'Item B', 'quantity' => 1, 'unit_price' => 100],
            ],
        ];

        $create = $this->postJson('/api/v1/quotes', $payload);
        $create->assertCreated();
        $quoteId = $create->json('data.id');

        // Recalc totals performed; totals node present
        $show = $this->getJson("/api/v1/quotes/{$quoteId}");
        $show->assertOk()->assertJsonPath('data.totals.total', 140.0);

        // Generate PDF (POST)
        $pdf = $this->postJson("/api/v1/quotes/{$quoteId}/pdf");
        $pdf->assertOk()->assertJsonPath('data.quote.id', $quoteId);
        // GET alias
        $pdfGet = $this->getJson("/api/v1/quotes/{$quoteId}/pdf");
        $pdfGet->assertOk();

        // Submit for approval with threshold 50
        config(['quotes.discount_approval_threshold' => 50]);
        $submit = $this->postJson("/api/v1/quotes/{$quoteId}/submit_for_approval");
        $submit->assertOk()->assertJsonPath('data.status', 'awaiting_approval');

        // Send must be blocked while not approved
        Mail::fake();
        $sendBlocked = $this->postJson("/api/v1/quotes/{$quoteId}/send", ['to' => 'client@example.com']);
        $sendBlocked->assertStatus(422);
        Mail::assertNothingQueued();

        // Approve (owner has approve_discount)
        $approve = $this->postJson("/api/v1/quotes/{$quoteId}/approve");
        $approve->assertOk();

        // Now send should queue mail and set status sent
        $send = $this->postJson("/api/v1/quotes/{$quoteId}/send", ['to' => 'client@example.com']);
        $send->assertOk();
        Mail::assertQueued(QuotePdfMail::class);

        // Public endpoints
        $quote = Quote::query()->find($quoteId);
        $token = app(QuotePublicLinkService::class)->generate($quote, 3600);
        $publicShow = $this->getJson('/api/v1/public/quotes/'.$token);
        $publicShow->assertOk()->assertJsonPath('data.id', $quoteId);

        $publicAccept = $this->postJson('/api/v1/public/quotes/'.$token.'/accept');
        $publicAccept->assertOk()->assertJsonPath('data.status', 'accepted');

        // Internal decline (should set back to declined)
        $decline = $this->postJson("/api/v1/quotes/{$quoteId}/decline");
        $decline->assertOk()->assertJsonPath('data.status', 'declined');
    }
}
