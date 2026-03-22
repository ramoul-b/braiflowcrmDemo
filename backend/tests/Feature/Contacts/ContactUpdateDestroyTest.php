<?php

namespace Tests\Feature\Contacts;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Contact;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContactUpdateDestroyTest extends TestCase
{
    use RefreshDatabase;

    private function actingOwner(): User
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

        return $user;
    }

    public function test_owner_can_update_contact(): void
    {
        $user = $this->actingOwner();

        $contact = Contact::factory()->for($user->account)->for($user->team)->create([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
        ]);

        $payload = [
            'first_name' => 'Ada',
            'last_name' => 'Byron',
            'email' => 'ada.lovelace@example.com',
        ];

        $response = $this->putJson("/api/v1/contacts/{$contact->id}", $payload);

        $response->assertOk()
            ->assertJsonFragment([
                'last_name' => 'Byron',
                'email' => 'ada.lovelace@example.com',
            ]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'account_id' => $user->account_id,
            'last_name' => 'Byron',
            'email' => 'ada.lovelace@example.com',
        ]);
    }

    public function test_owner_can_delete_contact(): void
    {
        $user = $this->actingOwner();

        $contact = Contact::factory()->for($user->account)->for($user->team)->create();

        $response = $this->deleteJson("/api/v1/contacts/{$contact->id}");

        $response->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);
    }
}

