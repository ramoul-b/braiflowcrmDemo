<?php

namespace Tests\Feature\Licensing;

use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LicenseRequiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_returns_402_when_license_required_and_inactive(): void
    {
        // Force license required and remove any stored token
        Config::set('license.required', true);
        $store = config('license.store_path');
        if (File::exists($store)) File::delete($store);

        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/contacts')->assertStatus(402);

        // Auth endpoints should remain accessible
        $this->postJson('/api/v1/auth/logout')->assertStatus(200);

        // License status endpoints should remain accessible
        $this->getJson('/api/v1/license')->assertOk();
    }
}

