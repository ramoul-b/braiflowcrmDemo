<?php

namespace Tests\Feature\Invoices;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CreditNotesTest extends TestCase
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

    public function test_credit_note_crud_and_pdf_and_partial_payment_flow(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        // Create an invoice with 2 lines (total 220)
        $resInv = $this->postJson('/api/v1/invoices', [
            'currency' => 'EUR',
            'lines' => [
                ['description' => 'L1', 'qty' => 1, 'unit_price' => 120, 'tax_rate' => 0],
                ['description' => 'L2', 'qty' => 2, 'unit_price' => 50, 'tax_rate' => 0],
            ],
        ]);
        $resInv->assertCreated();
        $invoiceId = $resInv->json('data.id');
        $total = (float) $resInv->json('data.total_ttc');
        $this->assertEquals(220.0, $total);

        // Create a credit note of 20
        $resCN = $this->postJson('/api/v1/credit-notes', [
            'invoice_id' => $invoiceId,
            'total' => 20,
            'reason' => 'Gesture',
        ]);
        $resCN->assertCreated();
        $creditId = $resCN->json('data.id');

        // Generate PDF
        $resPdf = $this->getJson("/api/v1/credit-notes/{$creditId}/pdf");
        $resPdf->assertOk();

        // Pay remainder (200)
        $pay = $this->postJson("/api/v1/invoices/{$invoiceId}/payments", [
            'amount' => 200,
            'method' => 'card',
        ]);
        $pay->assertCreated();

        // Fetch invoice, expect 0 balance_due and status paid
        $show = $this->getJson("/api/v1/invoices/{$invoiceId}");
        $show->assertOk();
        $this->assertEquals(0.0, (float) $show->json('data.balance_due'));
        $this->assertEquals('paid', $show->json('data.status'));
    }
}

