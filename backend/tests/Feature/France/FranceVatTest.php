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

class FranceVatTest extends TestCase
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

    public function test_tva_report_and_export(): void
    {
        [$account, $team, $owner] = $this->makeOwnerFr();
        $period = now()->format('Y-m');

        $invoice = Invoice::factory()->create(['account_id' => $account->id, 'team_id' => $team->id, 'owner_id' => $owner->id, 'issue_date' => now()->toDateString()]);
        InvoiceLine::create(['invoice_id' => $invoice->id, 'description' => 'T20', 'qty' => 2, 'unit_price' => 50, 'tax_rate' => 20, 'total' => 120, 'position' => 0]);
        InvoiceLine::create(['invoice_id' => $invoice->id, 'description' => 'T10', 'qty' => 1, 'unit_price' => 100, 'tax_rate' => 10, 'total' => 110, 'position' => 1]);

        $res = $this->getJson("/api/v1/fr/reports/tva?period={$period}");
        $res->assertOk();
        $data = $res->json('data');
        $this->assertSame($period, $data['period']);
        $this->assertNotEmpty($data['items']);

        $csv = $this->get("/api/v1/fr/reports/tva/export?period={$period}", ['Accept' => 'text/csv']);
        $csv->assertOk();
        $this->assertTrue(str_starts_with($csv->headers->get('Content-Type') ?? '', 'text/csv'));
        $this->assertStringContainsString('rate,base,tax,count,currency,period', $csv->getContent());
    }
}

