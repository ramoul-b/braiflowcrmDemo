<?php

namespace Tests\Feature\Products;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Product;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProductApiTest extends TestCase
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

    public function test_crud_and_search_sort(): void
    {
        [$account, $team, $user] = $this->actingOwner();

        // Create
        $create = $this->postJson('/api/v1/products', [
            'sku' => 'ABC-001',
            'name' => 'Alpha',
            'unit_price' => 10,
            'currency' => 'eur',
        ]);
        $create->assertCreated();
        $id = $create->json('data.id');
        $this->assertNotEmpty($id);

        // Unique SKU per account
        $dup = $this->postJson('/api/v1/products', [
            'sku' => 'ABC-001',
            'name' => 'Alpha 2',
            'unit_price' => 12,
            'currency' => 'EUR',
        ]);
        $dup->assertStatus(422);

        // Create another
        Product::factory()->create(['account_id' => $account->id, 'team_id' => $team->id, 'owner_id' => $user->id, 'sku' => 'ZZZ-999', 'name' => 'Zulu', 'unit_price' => 99, 'currency' => 'EUR']);

        // Index with q
        $list = $this->getJson('/api/v1/products?q=ABC&sort=-unit_price&per_page=10');
        $list->assertOk()->assertJsonFragment(['sku' => 'ABC-001']);

        // Update
        $upd = $this->putJson("/api/v1/products/{$id}", ['name' => 'Alpha X']);
        $upd->assertOk()->assertJsonFragment(['name' => 'Alpha X']);

        // Delete
        $del = $this->deleteJson("/api/v1/products/{$id}");
        $del->assertNoContent();
    }
}

