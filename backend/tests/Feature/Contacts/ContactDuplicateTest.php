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

class ContactDuplicateTest extends TestCase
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

    public function test_cannot_create_duplicate_contact_by_email(): void
    {
        $user = $this->actingOwner();

        Contact::factory()->for($user->account)->for($user->team)->create([
            'email' => 'ada@example.com',
            'phone' => '+33123456780',
        ]);

        $payload = [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+33123456789',
        ];

        $response = $this->postJson('/api/v1/contacts', $payload);
        $response->assertStatus(409);
        $response->assertJsonStructure([
            'errors' => ['conflicts' => ['email']],
        ]);
    }

    public function test_cannot_create_duplicate_contact_by_phone(): void
    {
        $user = $this->actingOwner();

        Contact::factory()->for($user->account)->for($user->team)->create([
            'email' => 'first@example.com',
            'phone' => '+33123456789',
        ]);

        $payload = [
            'first_name' => 'Alan',
            'last_name' => 'Turing',
            'email' => 'alan@example.com',
            'phone' => '+33123456789',
        ];

        $response = $this->postJson('/api/v1/contacts', $payload);
        $response->assertStatus(409);
        $response->assertJsonStructure([
            'errors' => ['conflicts' => ['phone']],
        ]);
    }
}

