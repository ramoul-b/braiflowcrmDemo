<?php

namespace Tests\Feature\Admin;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_metrics_ok_for_owner(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        /** @var User $user */
        $user = User::factory()->for($account)->for($team)->create();
        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/admin/metrics');
        $response->assertOk();
        $response->assertJsonPath('data.users', 1);
        $response->assertJsonStructure(['data' => ['users','teams','quotes_30d','invoices_30d','revenue_30d','overdue_invoices','license' => ['required','status']]]);
    }

    public function test_admin_metrics_forbidden_without_permission(): void
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        /** @var User $user */
        $user = User::factory()->for($account)->for($team)->create();
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/admin/metrics')->assertForbidden();
    }
}
