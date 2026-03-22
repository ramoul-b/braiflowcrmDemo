<?php

namespace Tests\Feature\Contacts;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Company;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContactImportCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_creates_company_and_links_contact(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $actor = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $actor->assignRole('owner');
        $registrar->setPermissionsTeamId(null);
        Sanctum::actingAs($actor);

        // Prepare CSV in storage with token meta
        Storage::fake('local');
        $token = 'test-token-123';
        $csv = "company,website,contact_email\nAcme,https://acme.test,jane@example.com\n";
        Storage::disk('local')->put("tmp/imports/{$token}.csv", $csv);
        Storage::disk('local')->put("tmp/imports/{$token}.json", json_encode(['delimiter' => ',', 'has_header' => true, 'uploaded_by' => $actor->id, 'uploaded_at' => now()->toISOString()]));

        $mapping = [
            'company' => 'company_name',
            'website' => 'company_website',
            'contact_email' => 'email',
        ];

        $resp = $this->postJson('/api/v1/contacts/import/execute', [
            'token' => $token,
            'mapping' => $mapping,
            'defaults' => [ 'owner_id' => $actor->id, 'team_id' => $team->id ],
            'options' => [],
        ]);
        $resp->assertOk();

        $this->assertDatabaseHas('companies', [ 'account_id' => $account->id, 'name' => 'Acme', 'website' => 'https://acme.test' ]);
        /** @var Company $company */
        $company = Company::query()->where('account_id', $account->id)->where('name', 'Acme')->firstOrFail();
        $this->assertDatabaseHas('contacts', [ 'email' => 'jane@example.com', 'company_id' => $company->id ]);
    }
}

