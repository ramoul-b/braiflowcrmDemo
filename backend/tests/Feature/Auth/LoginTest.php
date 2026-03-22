<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_email_and_password(): void
    {
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'company_name' => 'Luce SRL',
            'name' => 'Giulia Rossi',
            'email' => 'giulia@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $registerResponse->assertCreated();

        $this->postJson('/api/v1/auth/logout')->assertOk();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'giulia@example.com',
            'password' => 'Password123!',
            'remember' => true,
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.user.account.name', 'Luce SRL');

        $this->assertAuthenticated();
    }
}
