<?php

namespace Tests\Feature\CreditNotes;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CreditNoteApiTest extends TestCase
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

    public function test_create_credit_note_requires_positive_total_or_lines(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        // Create an invoice via API
        $res = $this->postJson('/api/v1/invoices', [
            'currency' => 'EUR',
            'lines' => [
                ['description' => 'Service', 'qty' => 1, 'unit_price' => 100, 'tax_rate' => 0],
            ],
        ]);
        $res->assertCreated();
        $invoiceId = $res->json('data.id');

        // Invalid: missing total and lines
        $bad = $this->postJson('/api/v1/credit-notes', [
            'invoice_id' => $invoiceId,
        ]);
        $bad->assertStatus(422);

        // Invalid: non-positive total
        $bad2 = $this->postJson('/api/v1/credit-notes', [
            'invoice_id' => $invoiceId,
            'total' => 0,
        ]);
        $bad2->assertStatus(422);

        // Valid: with total
        $ok = $this->postJson('/api/v1/credit-notes', [
            'invoice_id' => $invoiceId,
            'total' => 10,
            'reason' => 'partial refund',
        ]);
        $ok->assertCreated();
        $creditId = $ok->json('data.id');

        // Generate PDF
        $pdf = $this->getJson("/api/v1/credit-notes/{$creditId}/pdf");
        $pdf->assertOk();
    }
}

