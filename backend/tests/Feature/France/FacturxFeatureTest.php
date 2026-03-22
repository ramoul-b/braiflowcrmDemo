<?php

namespace Tests\Feature\France;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FacturxFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function makeOwnerFr(): array
    {
        $account = Account::factory()->create(['country_code' => 'FR', 'tax_pack' => 'france']);
        $team = Team::factory()->for($account)->default()->create();
        $owner = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $owner->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($owner);
        return [$account, $team, $owner];
    }

    public function test_generate_and_get_facturx_xml_and_pdf(): void
    {
        [$account, $team, $owner] = $this->makeOwnerFr();

        $invoice = Invoice::factory()->create(['account_id' => $account->id, 'team_id' => $team->id, 'owner_id' => $owner->id, 'issue_date' => now()->toDateString()]);
        InvoiceLine::create(['invoice_id' => $invoice->id, 'description' => 'Item', 'qty' => 1, 'unit_price' => 100, 'tax_rate' => 20, 'total' => 120, 'position' => 0]);

        $gen = $this->postJson("/api/v1/fr/facturx/invoices/{$invoice->id}/xml");
        $gen->assertStatus(201)->assertJsonPath('data.status', 'generated');

        $get = $this->get("/api/v1/fr/facturx/invoices/{$invoice->id}/xml");
        $get->assertOk();
        $this->assertStringContainsString('<FacturX', $get->getContent());

        $status = $this->getJson("/api/v1/fr/facturx/invoices/{$invoice->id}/xml/status");
        $status->assertOk()->assertJsonPath('data.validation.ok', true);

        $pdf = $this->get("/api/v1/fr/facturx/invoices/{$invoice->id}/pdf");
        $pdf->assertOk();
        $this->assertTrue(str_starts_with($pdf->headers->get('Content-Type') ?? '', 'application/pdf'));
    }
}

