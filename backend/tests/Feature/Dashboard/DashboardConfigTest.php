<?php

namespace Tests\Feature\Dashboard;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\DashboardOverride;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardConfigTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role, ?Account $account = null): array
    {
        $account = $account ?? Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole($role);
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($user);

        return [$account, $team, $user];
    }

    public function test_owner_receives_dashboard_config_with_catalog_and_template(): void
    {
        [$account] = $this->actingAsRole('owner');

        $response = $this->getJson('/api/v1/dashboard/config');

        $response->assertOk();
        $response->assertJsonPath('data.templateVersion', 7);
        $response->assertJsonPath('data.roleTemplate.role', 'owner');
        $response->assertJsonPath('data.roleTemplate.version', 7);
        $response->assertJsonStructure([
            'message',
            'data' => [
                'templateVersion',
                'roleTemplate' => ['role', 'version', 'widgets'],
                'userOverrides' => ['hiddenKeys', 'order'],
                'widgetCatalog',
            ],
        ]);

        $templateKeys = collect($response->json('data.roleTemplate.widgets'))->pluck('key')->all();
        $catalog = $response->json('data.widgetCatalog');

        $this->assertContains('kpi.revenue_mtd', $templateKeys);
        $this->assertContains('chart.pipeline_by_owner', $templateKeys);
        $chartIndex = array_search('chart.revenue_trend_6m', $templateKeys, true);
        $pipelineIndex = array_search('chart.pipeline_by_owner', $templateKeys, true);
        $dealsIndex = array_search('alert.deals_stagnant', $templateKeys, true);
        $this->assertIsInt($chartIndex);
        $this->assertIsInt($pipelineIndex);
        $this->assertIsInt($dealsIndex);
        $this->assertLessThan($dealsIndex, $chartIndex);
        $this->assertLessThan($dealsIndex, $pipelineIndex);
        $approvalsIndex = array_search('ai.agent_pending_approvals', $templateKeys, true);
        $priorityDealsIndex = array_search('list.priority_deals', $templateKeys, true);
        $this->assertIsInt($approvalsIndex);
        $this->assertIsInt($priorityDealsIndex);
        $this->assertLessThan($priorityDealsIndex, $approvalsIndex);
        $this->assertArrayHasKey('kpi.revenue_mtd', $catalog);
        $this->assertArrayHasKey('ai.agent_pending_approvals', $catalog);
    }

    public function test_agents_widget_is_hidden_when_feature_flag_is_disabled(): void
    {
        [$account, , $user] = $this->actingAsRole('owner');

        $account->update([
            'features' => [
                'agents_ai' => false,
            ],
        ]);

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/dashboard/config')->assertOk();

        $templateKeys = collect($response->json('data.roleTemplate.widgets'))->pluck('key')->all();
        $catalog = $response->json('data.widgetCatalog');

        $this->assertNotContains('ai.agent_pending_approvals', $templateKeys);
        $this->assertArrayNotHasKey('ai.agent_pending_approvals', $catalog);
    }

    public function test_can_save_and_read_dashboard_overrides(): void
    {
        [, , $user] = $this->actingAsRole('owner');

        $save = $this->putJson('/api/v1/dashboard/overrides', [
            'hiddenKeys' => ['alert.invoices_overdue', 'unknown.widget'],
            'order' => ['kpi.revenue_mtd', 'chart.revenue_trend_6m', 'unknown.widget'],
        ]);

        $save->assertOk();
        $save->assertJsonPath('data.templateVersion', 7);
        $save->assertJsonPath('data.hiddenKeys.0', 'alert.invoices_overdue');
        $save->assertJsonMissingPath('data.hiddenKeys.1');
        $save->assertJsonPath('data.order.0', 'kpi.revenue_mtd');
        $save->assertJsonPath('data.order.1', 'chart.revenue_trend_6m');

        Sanctum::actingAs($user);
        $config = $this->getJson('/api/v1/dashboard/config')->assertOk();
        $config->assertJsonPath('data.userOverrides.hiddenKeys.0', 'alert.invoices_overdue');
        $config->assertJsonPath('data.userOverrides.order.0', 'kpi.revenue_mtd');
        $config->assertJsonPath('data.userOverrides.order.1', 'chart.revenue_trend_6m');

        $this->assertDatabaseHas('dashboard_overrides', [
            'account_id' => $user->account_id,
            'user_id' => $user->id,
            'template_version' => 7,
        ]);
    }

    public function test_can_load_dashboard_widgets_batch(): void
    {
        $this->actingAsRole('owner');

        $response = $this->getJson('/api/v1/dashboard/widgets?keys=kpi.revenue_mtd,chart.pipeline_by_owner,list.hot_leads,unknown.widget');

        $response->assertOk();
        $response->assertJsonStructure([
            'message',
            'data' => [
                'items' => [
                    'kpi.revenue_mtd' => ['status', 'data'],
                    'chart.pipeline_by_owner' => ['status', 'data'],
                    'list.hot_leads' => ['status', 'data'],
                ],
            ],
        ]);
        $response->assertJsonMissingPath('data.items.unknown.widget');
    }

    public function test_sales_template_includes_v2_widgets_when_ai_insights_enabled(): void
    {
        [$account, , $user] = $this->actingAsRole('sales_manager');
        $account->update([
            'features' => array_merge((array) ($account->features ?? []), [
                'ai_insights' => true,
            ]),
        ]);

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/dashboard/config')->assertOk();

        $templateWidgets = collect($response->json('data.roleTemplate.widgets'));
        $templateKeys = $templateWidgets->pluck('key')->all();
        $this->assertContains('chart.revenue_trend_6m', $templateKeys);
        $this->assertContains('chart.ar_aging', $templateKeys);
        $this->assertContains('chart.pipeline_by_owner', $templateKeys);

        $chartIndex = array_search('chart.revenue_trend_6m', $templateKeys, true);
        $agingIndex = array_search('chart.ar_aging', $templateKeys, true);
        $pipelineByOwnerIndex = array_search('chart.pipeline_by_owner', $templateKeys, true);
        $dealsIndex = array_search('alert.deals_stagnant', $templateKeys, true);
        $hotLeadsIndex = array_search('list.hot_leads', $templateKeys, true);

        $this->assertIsInt($chartIndex);
        $this->assertIsInt($agingIndex);
        $this->assertIsInt($pipelineByOwnerIndex);
        $this->assertIsInt($dealsIndex);
        $this->assertIsInt($hotLeadsIndex);
        $this->assertLessThan($dealsIndex, $chartIndex);
        $this->assertLessThan($dealsIndex, $agingIndex);
        $this->assertLessThan($dealsIndex, $pipelineByOwnerIndex);
        $this->assertLessThan($hotLeadsIndex, $chartIndex);

        $chartWidget = $templateWidgets->firstWhere('key', 'chart.revenue_trend_6m');
        $this->assertSame(1, (int) ($chartWidget['w'] ?? 0));
    }

    public function test_can_load_team_target_progress_widget_endpoint(): void
    {
        [$account, , $user] = $this->actingAsRole('sales_manager');
        $account->update([
            'features' => array_merge((array) ($account->features ?? []), [
                'dashboard_team_target' => 200000,
            ]),
        ]);

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/dashboard/widgets/kpi.team_target_progress');
        $response->assertOk();
        $response->assertJsonStructure([
            'message',
            'data' => [
                'status',
                'data' => ['target', 'current', 'percentage', 'period'],
            ],
        ]);
        $response->assertJsonPath('data.data.target', 200000.0);
    }

    public function test_old_override_version_is_migrated_to_template_v2_with_order_reset_and_hidden_preserved(): void
    {
        [$account, , $user] = $this->actingAsRole('sales_manager');
        $account->update([
            'features' => array_merge((array) ($account->features ?? []), [
                'ai_insights' => true,
            ]),
        ]);

        DashboardOverride::query()->create([
            'account_id' => $account->id,
            'user_id' => $user->id,
            'hidden_keys' => ['list.hot_leads', 'unknown.widget'],
            'order_keys' => ['chart.ar_aging', 'unknown.widget', 'kpi.pipeline_value'],
            'template_version' => 1,
        ]);

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/dashboard/config')->assertOk();

        $response->assertJsonPath('data.templateVersion', 7);
        $response->assertJsonPath('data.userOverrides.hiddenKeys.0', 'list.hot_leads');
        $response->assertJsonPath('data.userOverrides.order', []);

        $templateKeys = collect($response->json('data.roleTemplate.widgets'))->pluck('key')->all();
        $this->assertSame('chart.revenue_trend_6m', $templateKeys[0]);
        $chartIndex = array_search('chart.revenue_trend_6m', $templateKeys, true);
        $dealsIndex = array_search('alert.deals_stagnant', $templateKeys, true);
        $hotLeadsIndex = array_search('list.hot_leads', $templateKeys, true);
        $pipelineByOwnerIndex = array_search('chart.pipeline_by_owner', $templateKeys, true);
        $this->assertIsInt($chartIndex);
        $this->assertIsInt($dealsIndex);
        $this->assertIsInt($hotLeadsIndex);
        $this->assertIsInt($pipelineByOwnerIndex);
        $this->assertLessThan($dealsIndex, $chartIndex);
        $this->assertLessThan($dealsIndex, $pipelineByOwnerIndex);
        $this->assertLessThan($hotLeadsIndex, $chartIndex);

        $override = DashboardOverride::query()
            ->where('account_id', $account->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->assertSame(7, (int) $override->template_version);
        $this->assertSame(['list.hot_leads'], $override->hidden_keys);
        $this->assertSame([], $override->order_keys);
    }
}
