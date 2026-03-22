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
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FpaXmlValidationTest extends TestCase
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

    public function test_xml_validates_ok_with_minimal_local_xsd(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();
        Config::set('italy.fpa.validate', true);
        Config::set('italy.fpa.xsd_path', base_path('resources/xsd/fatturapa_v12.xsd'));
        Config::set('italy.issuer.sede', [
            'indirizzo' => 'Via Test 1',
            'cap' => '00100',
            'comune' => 'Roma',
            'provincia' => 'RM',
            'nazione' => 'IT',
        ]);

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
        $invoice = Invoice::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'quote_id' => $quote->id,
            'status' => 'draft',
            'sequence_number' => 2,
            'currency' => 'EUR',
            'total_ttc' => 100,
        ]);

        $resGen = $this->postJson("/api/v1/it/fpa/invoices/{$invoice->id}/xml");
        $resGen->assertStatus(201);
        $resGen->assertJsonPath('data.validation.ok', true);
    }

    public function test_xml_validation_reports_missing_xsd(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();
        Config::set('italy.fpa.validate', true);
        Config::set('italy.fpa.xsd_path', base_path('resources/xsd/does_not_exist.xsd'));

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
        $invoice = Invoice::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'quote_id' => $quote->id,
            'status' => 'draft',
            'sequence_number' => 3,
            'currency' => 'EUR',
            'total_ttc' => 100,
        ]);

        $resGen = $this->postJson("/api/v1/it/fpa/invoices/{$invoice->id}/xml");
        $resGen->assertStatus(201);
        $resGen->assertJsonPath('data.validation.ok', false);
        $this->assertStringContainsString('XSD not found', json_encode($resGen->json('data.validation.errors')));
    }
}
