<?php

namespace Tests\Feature\Companies;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyIndex403Test extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_companies_view_is_forbidden(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();

        // Seed roles/permissions for the tenant (do not assign any role to user)
        app(SyncAccountRoles::class)($account, $team);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/companies')->assertForbidden();
    }
}

