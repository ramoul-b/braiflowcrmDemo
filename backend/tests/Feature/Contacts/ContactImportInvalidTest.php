<?php

namespace Tests\Feature\Contacts;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContactImportInvalidTest extends TestCase
{
    use RefreshDatabase;

    protected function owner(): array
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

        return [$account, $team, $actor];
    }

    public function test_invalid_mapping_returns_400(): void
    {
        [$account, $team, $actor] = $this->owner();

        // Provide an invalid mapping (scalar), controller should 400
        $resp = $this->postJson('/api/v1/contacts/import/execute', [
            'mapping' => 5,
            'defaults' => [ 'owner_id' => $actor->id, 'team_id' => $team->id ],
            'options' => [],
        ]);
        $resp->assertStatus(400);
    }

    public function test_empty_csv_returns_400(): void
    {
        [$account, $team, $actor] = $this->owner();

        Storage::fake('local');
        $token = 'empty-csv';
        Storage::disk('local')->put("tmp/imports/{$token}.csv", "");
        Storage::disk('local')->put("tmp/imports/{$token}.json", json_encode([
            'delimiter' => ',', 'has_header' => false, 'uploaded_by' => $actor->id, 'uploaded_at' => now()->toISOString(),
        ]));

        $resp = $this->postJson('/api/v1/contacts/import/execute', [
            'token' => $token,
            'mapping' => [ 'col_1' => 'first_name' ],
            'defaults' => [ 'owner_id' => $actor->id, 'team_id' => $team->id ],
            'options' => [ 'has_header' => false ],
        ]);
        $resp->assertStatus(400);
    }
}

