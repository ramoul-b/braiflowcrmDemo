<?php

namespace Tests\Feature\Italy;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FpaXmlTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOwnerUser(): array
    {
        $account = Account::factory()->create(['country_code' => 'IT', 'tax_pack' => 'italy']);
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

    public function test_generate_and_get_xml_with_status(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        // Create a minimal quote to associate company/contact data
        $quote = Quote::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'status' => 'accepted',
            'currency' => 'EUR',
            'billing_json' => [
                'address_line1' => 'Via Roma 1',
                'city' => 'Roma',
                'postal_code' => '00100',
                'country' => 'IT',
            ],
        ]);
        QuoteLine::factory()->create([
            'quote_id' => $quote->id,
            'description' => 'Prodotto',
            'quantity' => 1,
            'unit_price' => 100,
            'position' => 0,
        ]);

        // Create a draft invoice from the quote quickly
        $invoice = Invoice::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'quote_id' => $quote->id,
            'status' => 'draft',
            'sequence_number' => 1,
            'currency' => 'EUR',
            'total_ttc' => 100,
        ]);

        // Generate XML
        $resGen = $this->postJson("/api/v1/it/fpa/invoices/{$invoice->id}/xml");
        $resGen->assertStatus(201);
        $resGen->assertJsonStructure(['data' => ['id','xml_path','status','validation' => ['ok','errors']]]);

        // Read XML
        $resGet = $this->get("/api/v1/it/fpa/invoices/{$invoice->id}/xml", ['Accept' => 'application/xml']);
        $resGet->assertStatus(200);
        $this->assertStringContainsString('<FatturaElettronica', $resGet->getContent());

        // Status endpoint
        $resStatus = $this->getJson("/api/v1/it/fpa/invoices/{$invoice->id}/xml/status");
        $resStatus->assertOk();
        $resStatus->assertJsonStructure(['data' => ['status','validation' => ['ok','errors'], 'xml_path']]);
    }
}
