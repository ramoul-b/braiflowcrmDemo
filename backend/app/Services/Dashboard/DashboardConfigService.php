<?php

namespace App\Services\Dashboard;

use App\Models\DashboardOverride;
use App\Models\User;
use App\Services\Features\FeatureService;
use App\Services\License\LicenseService;
use Illuminate\Support\Collection;
use Throwable;

class DashboardConfigService
{
    private const TEMPLATE_VERSION = 7;

    private const ROLE_PRIORITY = [
        'owner',
        'admin',
        'manager',
        'sales_manager',
        'finance',
        'analyst',
        'sales_rep',
    ];

    /**
     * @var array<string, array{titleKey:string, permission:?string, featureFlag:?string, license:?string, minWidth:int, supportsAllTeams:bool, roles?:list<string>}>
     */
    private const WIDGET_CATALOG = [
        'kpi.revenue_mtd' => [
            'titleKey' => 'dash.widgets.kpi.revenue_mtd.title',
            'permission' => 'reports.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'kpi.pipeline_value' => [
            'titleKey' => 'dash.widgets.kpi.pipeline_value.title',
            'permission' => 'deals.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'kpi.tasks_due_today' => [
            'titleKey' => 'dash.widgets.kpi.tasks_due_today.title',
            'permission' => 'activities.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'kpi.team_target_progress' => [
            'titleKey' => 'dash.widgets.kpi.team_target_progress.title',
            'permission' => 'reports.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 2,
            'supportsAllTeams' => true,
        ],
        'alert.deals_stagnant' => [
            'titleKey' => 'dash.widgets.alert.deals_stagnant.title',
            'permission' => 'deals.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'alert.invoices_overdue' => [
            'titleKey' => 'dash.widgets.alert.invoices_overdue.title',
            'permission' => 'invoices.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'list.priority_deals' => [
            'titleKey' => 'dash.widgets.list.priority_deals.title',
            'permission' => 'deals.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'list.hot_leads' => [
            'titleKey' => 'dash.widgets.list.hot_leads.title',
            'permission' => 'leads.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'chart.revenue_trend_6m' => [
            'titleKey' => 'dash.widgets.chart.revenue_trend_6m.title',
            'permission' => 'reports.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'chart.ar_aging' => [
            'titleKey' => 'dash.widgets.chart.ar_aging.title',
            'permission' => 'reports.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 2,
            'supportsAllTeams' => true,
        ],
        'chart.pipeline_by_owner' => [
            'titleKey' => 'dash.widgets.chart.pipeline_by_owner.title',
            'permission' => 'reports.view',
            'featureFlag' => null,
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
        ],
        'ai.agent_pending_approvals' => [
            'titleKey' => 'dash.widgets.ai.agent_pending_approvals.title',
            'permission' => 'agents.approve_actions',
            'featureFlag' => 'agents_ai',
            'license' => 'ai_pack',
            'minWidth' => 1,
            'supportsAllTeams' => false,
        ],
        'ai.smart_insight' => [
            'titleKey' => 'dash.widgets.ai.smart_insight.title',
            'permission' => 'reports.view',
            'featureFlag' => 'ai_insights',
            'license' => null,
            'minWidth' => 2,
            'supportsAllTeams' => true,
            'roles' => ['owner', 'sales_manager'],
        ],
        'ai.sales_health_score' => [
            'titleKey' => 'dash.widgets.ai.sales_health_score.title',
            'permission' => 'reports.view',
            'featureFlag' => 'ai_insights',
            'license' => null,
            'minWidth' => 1,
            'supportsAllTeams' => true,
            'roles' => ['owner', 'sales_manager'],
        ],
    ];

    /**
     * @var array<string, list<array{key:string, order:int, w:int, span?:int, variant?:string, defaultHidden:bool}>>
     */
    private const ROLE_TEMPLATES = [
        'owner' => [
            ['key' => 'chart.revenue_trend_6m', 'order' => 10, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'chart.ar_aging', 'order' => 20, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'chart.pipeline_by_owner', 'order' => 30, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'kpi.revenue_mtd', 'order' => 40, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'kpi.pipeline_value', 'order' => 50, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'kpi.tasks_due_today', 'order' => 60, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'alert.deals_stagnant', 'order' => 70, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'alert.invoices_overdue', 'order' => 80, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'ai.agent_pending_approvals', 'order' => 90, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'list.hot_leads', 'order' => 100, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'list.priority_deals', 'order' => 110, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
        ],
        'admin' => [
            ['key' => 'chart.revenue_trend_6m', 'order' => 10, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'chart.ar_aging', 'order' => 20, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'chart.pipeline_by_owner', 'order' => 30, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'kpi.revenue_mtd', 'order' => 40, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'kpi.pipeline_value', 'order' => 50, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'kpi.tasks_due_today', 'order' => 60, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'alert.deals_stagnant', 'order' => 70, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'alert.invoices_overdue', 'order' => 80, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'ai.agent_pending_approvals', 'order' => 90, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'list.hot_leads', 'order' => 100, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'list.priority_deals', 'order' => 110, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
        ],
        'sales_manager' => [
            ['key' => 'chart.revenue_trend_6m', 'order' => 10, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'chart.ar_aging', 'order' => 20, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'chart.pipeline_by_owner', 'order' => 30, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'kpi.revenue_mtd', 'order' => 40, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'kpi.pipeline_value', 'order' => 50, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'kpi.tasks_due_today', 'order' => 60, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'alert.deals_stagnant', 'order' => 70, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'alert.invoices_overdue', 'order' => 80, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'ai.agent_pending_approvals', 'order' => 90, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'list.hot_leads', 'order' => 100, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'list.priority_deals', 'order' => 110, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
        ],
        'finance' => [
            ['key' => 'kpi.revenue_mtd', 'order' => 10, 'w' => 1, 'defaultHidden' => false],
            ['key' => 'kpi.tasks_due_today', 'order' => 20, 'w' => 1, 'defaultHidden' => true],
            ['key' => 'alert.invoices_overdue', 'order' => 30, 'w' => 1, 'defaultHidden' => false],
            ['key' => 'chart.revenue_trend_6m', 'order' => 40, 'w' => 2, 'defaultHidden' => false],
            ['key' => 'chart.ar_aging', 'order' => 50, 'w' => 2, 'defaultHidden' => false],
        ],
        'analyst' => [
            ['key' => 'kpi.revenue_mtd', 'order' => 10, 'w' => 1, 'defaultHidden' => false],
            ['key' => 'kpi.pipeline_value', 'order' => 20, 'w' => 1, 'defaultHidden' => false],
            ['key' => 'alert.deals_stagnant', 'order' => 30, 'w' => 1, 'defaultHidden' => false],
            ['key' => 'alert.invoices_overdue', 'order' => 40, 'w' => 1, 'defaultHidden' => false],
            ['key' => 'chart.revenue_trend_6m', 'order' => 50, 'w' => 2, 'defaultHidden' => false],
            ['key' => 'chart.ar_aging', 'order' => 60, 'w' => 2, 'defaultHidden' => false],
        ],
        'sales_rep' => [
            ['key' => 'chart.revenue_trend_6m', 'order' => 10, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'chart.ar_aging', 'order' => 20, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'chart.pipeline_by_owner', 'order' => 30, 'w' => 1, 'span' => 4, 'variant' => 'hero', 'defaultHidden' => false],
            ['key' => 'kpi.revenue_mtd', 'order' => 40, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'kpi.pipeline_value', 'order' => 50, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'kpi.tasks_due_today', 'order' => 60, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'alert.deals_stagnant', 'order' => 70, 'w' => 1, 'span' => 3, 'defaultHidden' => false],
            ['key' => 'alert.invoices_overdue', 'order' => 80, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'ai.agent_pending_approvals', 'order' => 90, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'list.hot_leads', 'order' => 100, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
            ['key' => 'list.priority_deals', 'order' => 110, 'w' => 1, 'span' => 6, 'defaultHidden' => false],
        ],
    ];

    public function __construct(
        private readonly FeatureService $features,
        private readonly LicenseService $license,
    ) {
    }

    /**
     * @return array{
     *   templateVersion: int,
     *   roleTemplate: array{role:string,version:int,widgets:list<array{key:string,order:int,w:int,span:int,variant:string,defaultHidden:bool}>},
     *   userOverrides: array{hiddenKeys:list<string>,order:list<string>},
     *   widgetCatalog: array<string, array{titleKey:string,permission:?string,featureFlag:?string,license:?string,minWidth:int,supportsAllTeams:bool}>
     * }
     */
    public function forUser(User $user): array
    {
        $user->loadMissing(['account', 'roles:id,name']);

        $role = $this->resolveRole($user);
        $template = self::ROLE_TEMPLATES[$role] ?? self::ROLE_TEMPLATES['sales_rep'];

        $catalog = [];
        foreach (self::WIDGET_CATALOG as $key => $meta) {
            if (! $this->isWidgetAllowed($user, $meta)) {
                continue;
            }
            $catalog[$key] = $meta;
        }

        $templateWidgets = [];
        foreach ($template as $widget) {
            $key = (string) $widget['key'];
            if (! array_key_exists($key, $catalog)) {
                continue;
            }

            $minWidth = (int) ($catalog[$key]['minWidth'] ?? 1);
            $width = max($minWidth, (int) $widget['w']);
            $width = $width >= 2 ? 2 : 1;

            $templateWidgets[] = [
                'key' => $key,
                'order' => (int) $widget['order'],
                'w' => $width,
                'span' => $this->normalizeSpan(isset($widget['span']) ? (int) $widget['span'] : ($width >= 2 ? 12 : 6)),
                'variant' => $this->normalizeVariant((string) ($widget['variant'] ?? 'default')),
                'defaultHidden' => (bool) $widget['defaultHidden'],
            ];
        }

        $overrides = DashboardOverride::query()
            ->where('account_id', $user->account_id)
            ->where('user_id', $user->id)
            ->first();

        $allowedKeys = array_values(array_keys($catalog));
        $hiddenKeys = $this->filterAllowedKeys((array) ($overrides?->hidden_keys ?? []), $allowedKeys);
        $orderKeys = $this->filterAllowedKeys((array) ($overrides?->order_keys ?? []), $allowedKeys);
        $overrideVersion = (int) ($overrides?->template_version ?? 1);
        $shouldResetOrder = $overrides !== null && $overrideVersion < self::TEMPLATE_VERSION;

        if ($shouldResetOrder) {
            $orderKeys = [];
        }

        if ($overrides !== null) {
            $currentHidden = $this->filterAllowedKeys((array) ($overrides->hidden_keys ?? []), $allowedKeys);
            $currentOrder = $this->filterAllowedKeys((array) ($overrides->order_keys ?? []), $allowedKeys);
            $currentVersion = (int) ($overrides->template_version ?? 1);
            $targetOrder = $shouldResetOrder ? [] : $currentOrder;

            if (
                $currentHidden !== $hiddenKeys
                || $currentOrder !== $targetOrder
                || $currentVersion !== self::TEMPLATE_VERSION
            ) {
                $overrides->forceFill([
                    'hidden_keys' => $hiddenKeys,
                    'order_keys' => $targetOrder,
                    'template_version' => self::TEMPLATE_VERSION,
                ])->save();
            }
        }

        return [
            'templateVersion' => self::TEMPLATE_VERSION,
            'roleTemplate' => [
                'role' => $role,
                'version' => self::TEMPLATE_VERSION,
                'widgets' => $templateWidgets,
            ],
            'userOverrides' => [
                'hiddenKeys' => $hiddenKeys,
                'order' => $orderKeys,
            ],
            'widgetCatalog' => $catalog,
        ];
    }

    /**
     * @param array{hiddenKeys?:list<string>,order?:list<string>} $input
     * @return array{hiddenKeys:list<string>,order:list<string>,templateVersion:int}
     */
    public function saveOverrides(User $user, array $input): array
    {
        $payload = $this->forUser($user);
        /** @var array<string, mixed> $catalog */
        $catalog = (array) ($payload['widgetCatalog'] ?? []);
        $allowedKeys = array_values(array_keys($catalog));

        $hiddenKeys = $this->filterAllowedKeys((array) ($input['hiddenKeys'] ?? []), $allowedKeys);
        $orderKeys = $this->filterAllowedKeys((array) ($input['order'] ?? []), $allowedKeys);

        DashboardOverride::query()->updateOrCreate(
            [
                'account_id' => $user->account_id,
                'user_id' => $user->id,
            ],
            [
                'hidden_keys' => $hiddenKeys,
                'order_keys' => $orderKeys,
                'template_version' => self::TEMPLATE_VERSION,
            ],
        );

        return [
            'hiddenKeys' => $hiddenKeys,
            'order' => $orderKeys,
            'templateVersion' => self::TEMPLATE_VERSION,
        ];
    }

    private function resolveRole(User $user): string
    {
        $roles = $user->getRoleNames()
            ->map(static fn (string $name): string => strtolower($name))
            ->values()
            ->all();

        foreach (self::ROLE_PRIORITY as $candidate) {
            if (in_array($candidate, $roles, true)) {
                if ($candidate === 'manager') {
                    return 'sales_manager';
                }
                return $candidate;
            }
        }

        return 'sales_rep';
    }

    /**
     * @param array{titleKey:string,permission:?string,featureFlag:?string,license:?string,minWidth:int,supportsAllTeams:bool,roles?:list<string>} $meta
     */
    private function isWidgetAllowed(User $user, array $meta): bool
    {
        $roles = $meta['roles'] ?? [];
        if (is_array($roles) && $roles !== []) {
            $role = $this->resolveRole($user);
            if (! in_array($role, $roles, true)) {
                return false;
            }
        }

        $permission = $meta['permission'] ?? null;
        if (is_string($permission) && $permission !== '' && ! $this->safeCan($user, $permission)) {
            return false;
        }

        $featureFlag = $meta['featureFlag'] ?? null;
        if (is_string($featureFlag) && $featureFlag !== '' && ! $this->features->enabled($featureFlag, $user->account)) {
            return false;
        }

        $licenseKey = $meta['license'] ?? null;
        if (is_string($licenseKey) && $licenseKey !== '' && ! $this->licenseAllows($licenseKey)) {
            return false;
        }

        return true;
    }

    private function safeCan(User $user, string $permission): bool
    {
        try {
            return $user->can($permission);
        } catch (Throwable) {
            return false;
        }
    }

    private function licenseAllows(string $licenseKey): bool
    {
        if (! $this->license->isRequired()) {
            return true;
        }

        $status = $this->license->status();
        if (($status['active'] ?? false) !== true) {
            return false;
        }

        $plan = strtolower(trim((string) ($status['plan'] ?? '')));
        if ($plan === '') {
            return false;
        }

        if ($plan === strtolower($licenseKey)) {
            return true;
        }

        $parts = preg_split('/[\s,;|]+/', $plan) ?: [];
        return in_array(strtolower($licenseKey), $parts, true);
    }

    /**
     * @param array<int, mixed> $keys
     * @param list<string> $allowedKeys
     * @return list<string>
     */
    private function filterAllowedKeys(array $keys, array $allowedKeys): array
    {
        $allow = array_flip($allowedKeys);

        return Collection::make($keys)
            ->map(static fn ($value): string => trim((string) $value))
            ->filter(static fn (string $value): bool => $value !== '' && isset($allow[$value]))
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeSpan(int $span): int
    {
        return match ($span) {
            3, 4, 6, 12 => $span,
            default => 6,
        };
    }

    private function normalizeVariant(string $variant): string
    {
        return $variant === 'hero' ? 'hero' : 'default';
    }
}
