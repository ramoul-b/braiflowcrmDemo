<?php

namespace Tests\Feature\Contacts;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_contacts_index_is_scoped_to_authenticated_account(): void
    {
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'company_name' => 'ItalCom',
            'name' => 'Sofia Bianchi',
            'email' => 'owner@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $registerResponse->assertCreated();

        $accountId = $registerResponse->json('data.account.id');
        $teamId = $registerResponse->json('data.team.id');
        $user = User::where('email', 'owner@example.com')->firstOrFail();

        Contact::factory()->create([
            'account_id' => $accountId,
            'team_id' => $teamId,
            'owner_id' => $user->id,
            'first_name' => 'Mario',
            'last_name' => 'Rossi',
            'email' => 'mario.rossi@example.com',
        ]);

        $otherAccount = Account::factory()->create();
        $otherTeam = Team::factory()->create([
            'account_id' => $otherAccount->id,
        ]);
        $otherUser = User::factory()->create([
            'account_id' => $otherAccount->id,
            'team_id' => $otherTeam->id,
        ]);

        Contact::factory()->create([
            'account_id' => $otherAccount->id,
            'team_id' => $otherTeam->id,
            'owner_id' => $otherUser->id,
            'first_name' => 'Luigi',
            'last_name' => 'Bianchi',
            'email' => 'luigi@example.com',
        ]);

        $response = $this->getJson('/api/v1/contacts');

        $response->assertOk();
        $response->assertJsonCount(1, 'data.data');

        $contacts = $response->json('data.data');
        $this->assertIsArray($contacts);
        $this->assertSame(['Mario'], array_column($contacts, 'first_name'));
    }
}
