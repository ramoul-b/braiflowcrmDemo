<?php

namespace Tests\Feature\Invoices;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use App\Models\Quote;
use App\Models\QuoteLine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class InvoicesFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOwnerUser(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();

        // Sync roles/permissions for this account/team and assign owner in team scope
        app(SyncAccountRoles::class)($account, $team);
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($user);
        return [$account, $team, $user];
    }

    public function test_convert_quote_requires_accepted_status(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        $quote = Quote::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'status' => 'draft',
            'currency' => 'EUR',
        ]);
        QuoteLine::factory()->create([
            'quote_id' => $quote->id,
            'description' => 'L1',
            'quantity' => 2,
            'unit_price' => 100,
            'position' => 0,
        ]);

        $res = $this->postJson("/api/v1/quotes/{$quote->id}/convert-to-invoice");
        $res->assertStatus(422);
    }

    public function test_convert_quote_payments_and_credit_notes_flow(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        // Accepted quote with 2 lines
        $quote = Quote::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'status' => 'accepted',
            'currency' => 'EUR',
        ]);
        QuoteLine::factory()->create([
            'quote_id' => $quote->id,
            'description' => 'L1',
            'quantity' => 1,
            'unit_price' => 120,
            'position' => 0,
        ]);
        QuoteLine::factory()->create([
            'quote_id' => $quote->id,
            'description' => 'L2',
            'quantity' => 2,
            'unit_price' => 50,
            'position' => 1,
        ]);

        // Convert to invoice
        $res = $this->postJson("/api/v1/quotes/{$quote->id}/convert-to-invoice");
        $res->assertOk();
        $invoice = $res->json('data');
        $invoiceId = $invoice['id'];
        $total = (float) ($invoice['total_ttc'] ?? ($invoice['totals']['grand_total'] ?? 0));
        $this->assertGreaterThan(0, $total);

        // Create a partial credit note (reduce by 20)
        $resCredit = $this->postJson("/api/v1/invoices/{$invoiceId}/credit-notes", [
            'total' => 20,
            'reason' => 'gesture',
        ]);
        $resCredit->assertCreated();
        $creditId = $resCredit->json('data.id');
        $this->assertNotEmpty($creditId);

        // Generate credit note PDF
        $resPdf = $this->postJson("/api/v1/credit-notes/{$creditId}/pdf");
        $resPdf->assertOk();

        // Pay the remainder: total - 20
        $resPay = $this->postJson("/api/v1/invoices/{$invoiceId}/payments", [
            'amount' => $total - 20,
            'method' => 'card',
        ]);
        $resPay->assertCreated();

        // Fetch invoice; expect paid and zero balance
        $show = $this->getJson("/api/v1/invoices/{$invoiceId}");
        $show->assertOk();
        $data = $show->json('data');
        $this->assertEquals(0.0, (float) $data['balance_due']);
        $this->assertEquals('paid', $data['status']);
        $this->assertNotEmpty($data['credit_notes']);
        $this->assertNotEmpty($data['payments']);
    }
}

