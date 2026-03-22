<?php

namespace Tests\Feature\Taxes;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TaxApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingOwner(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->default()->for($account)->create();
        $user = User::factory()->for($account)->for($team)->create(['password' => Hash::make('password')]);

        app(SyncAccountRoles::class)($account, $team);
        $reg = app(PermissionRegistrar::class);
        $reg->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $reg->setPermissionsTeamId(null);

        $this->actingAs($user);
        return [$account, $team, $user];
    }

    public function test_crud_and_index_filters(): void
    {
        [$account, $team, $user] = $this->actingOwner();

        // Create
        $create = $this->postJson('/api/v1/taxes', [
            'name' => 'TVA 20%',
            'code' => 'TVA20',
            'rate' => 20,
            'active' => true,
        ]);
        $create->assertCreated();
        $id = $create->json('data.id');

        // Index per_page and active
        $list = $this->getJson('/api/v1/taxes?per_page=5&active=1');
        $list->assertOk()->assertJsonFragment(['name' => 'TVA 20%']);

        // Update
        $upd = $this->putJson("/api/v1/taxes/{$id}", ['rate' => 5.5]);
        $upd->assertOk()->assertJsonFragment(['rate' => 5.5]);

        // Delete
        $del = $this->deleteJson("/api/v1/taxes/{$id}");
        $del->assertNoContent();
    }
}

