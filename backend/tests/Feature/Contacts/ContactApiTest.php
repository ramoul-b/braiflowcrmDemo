<?php

namespace Tests\Feature\Contacts;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_contact_within_tenant(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->default()->for($account)->create();

        $user = User::factory()
            ->for($account)
            ->for($team)
            ->create([
                'password' => Hash::make('password'),
            ]);

        app(SyncAccountRoles::class)($account, $team);

        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $permissionRegistrar->setPermissionsTeamId(null);

        $this->actingAs($user);

        $payload = [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+33123456789',
            'job_title' => 'Engineer',
        ];

        $response = $this->postJson('/api/v1/contacts', $payload);

        $response->assertCreated()
            ->assertJsonFragment([
                'email' => 'ada@example.com',
                'first_name' => 'Ada',
            ]);

        $this->assertDatabaseHas('contacts', [
            'account_id' => $account->id,
            'email' => 'ada@example.com',
            'owner_id' => $user->id,
        ]);
    }
}
