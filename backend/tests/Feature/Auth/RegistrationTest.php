<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_registration_creates_account_team_and_owner(): void
    {
        $payload = [
            'company_name' => 'Acme SpA',
            'locale' => 'it',
            'currency' => 'EUR',
            'timezone' => 'Europe/Rome',
            'team_name' => 'Vendite',
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertCreated();
        $response->assertJsonPath('data.user.account.name', 'Acme SpA');
        $response->assertJsonPath('data.user.email', 'ada@example.com');
        $response->assertJsonPath('data.user.team.name', 'Vendite');
        $response->assertJsonPath('data.user.roles.0', 'owner');
        $response->assertJsonPath('data.user.permissions.0', 'contacts.view');
        $response->assertJsonStructure([
            'message',
            'data' => [
                'token' => ['access_token', 'token_type', 'expires_at'],
                'user',
            ],
        ]);

        $this->assertDatabaseHas('accounts', [
            'name' => 'Acme SpA',
            'locale' => 'it',
            'currency' => 'EUR',
        ]);

        $user = User::query()->where('email', 'ada@example.com')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId($user->team_id);
        $this->assertTrue($user->hasRole('owner'));
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $token = $response->json('data.token.access_token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'ada@example.com');
    }
}
