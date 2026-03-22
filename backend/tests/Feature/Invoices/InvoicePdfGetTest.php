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

class InvoicePdfGetTest extends TestCase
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

    public function test_get_invoice_pdf_json_and_binary(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        // Create an invoice
        $resInv = $this->postJson('/api/v1/invoices', [
            'currency' => 'EUR',
            'lines' => [
                ['description' => 'Item', 'qty' => 1, 'unit_price' => 100, 'tax_rate' => 0],
            ],
        ]);
        $resInv->assertCreated();
        $invoiceId = $resInv->json('data.id');

        // JSON fallback (Accept: application/json)
        $json = $this->getJson("/api/v1/invoices/{$invoiceId}/pdf");
        $json->assertOk();
        $this->assertNotEmpty($json->json('data.path'));
        $this->assertNotEmpty($json->json('data.filename'));

        // Binary inline
        $bin = $this->get("/api/v1/invoices/{$invoiceId}/pdf", ['Accept' => 'application/pdf']);
        $bin->assertOk();
        $this->assertTrue(str_starts_with(strtolower($bin->headers->get('content-type') ?? ''), 'application/pdf'));

        // Force download
        $dl = $this->get("/api/v1/invoices/{$invoiceId}/pdf?download=1", ['Accept' => 'application/pdf']);
        $dl->assertOk();
        $this->assertStringContainsString('attachment', strtolower($dl->headers->get('content-disposition') ?? ''));
    }
}

