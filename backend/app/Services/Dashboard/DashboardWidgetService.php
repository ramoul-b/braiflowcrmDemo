<?php

namespace App\Services\Dashboard;

use App\Models\Activity;
use App\Models\AgentAction;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;

class DashboardWidgetService
{
    public function __construct(private readonly DashboardConfigService $configService)
    {
    }

    /**
     * @param list<string> $keys
     * @return array<string, array{status:string,data:mixed}>
     */
    public function resolve(User $user, array $keys, bool $allTeams): array
    {
        $resolved = [];
        foreach ($keys as $key) {
            $item = $this->resolveWidget($user, $key, $allTeams);
            if ($item !== null) {
                $resolved[$key] = $item;
            }
        }

        return $resolved;
    }

    /** @return array{status:string,data:mixed}|null */
    public function resolveWidget(User $user, string $key, bool $allTeams): ?array
    {
        $allowedKeys = array_keys($this->configService->forUser($user)['widgetCatalog'] ?? []);
        if (! in_array($key, $allowedKeys, true)) {
            return null;
        }

        return [
            'status' => 'ok',
            'data' => $this->resolveOne($user, $key, $allTeams),
        ];
    }

    private function resolveOne(User $user, string $key, bool $allTeams): mixed
    {
        return match ($key) {
            'kpi.revenue_mtd' => $this->kpiRevenueMtd($user, $allTeams),
            'kpi.pipeline_value' => $this->kpiPipelineValue($user, $allTeams),
            'kpi.tasks_due_today' => $this->tasksDueToday($user, $allTeams),
            'kpi.team_target_progress' => $this->teamTargetProgress($user, $allTeams),
            'alert.deals_stagnant' => $this->dealsStagnant($user, $allTeams),
            'alert.invoices_overdue' => $this->invoicesOverdue($user, $allTeams),
            'list.priority_deals' => $this->priorityDeals($user, $allTeams),
            'list.hot_leads' => $this->hotLeads($user, $allTeams),
            'chart.revenue_trend_6m' => $this->revenueTrend($user, $allTeams, 6),
            'chart.ar_aging' => $this->arAging($user, $allTeams),
            'chart.pipeline_by_owner' => $this->pipelineByOwner($user, $allTeams),
            'ai.agent_pending_approvals' => $this->agentPendingApprovals($user),
            'ai.smart_insight' => $this->smartInsight($user, $allTeams),
            'ai.sales_health_score' => $this->salesHealthScore($user, $allTeams),
            default => null,
        };
    }

    /**
     * @return array{total:float,value:float,previous:float,variation_pct:?float,variation_percent:?float,currency:string}
     */
    private function kpiRevenueMtd(User $user, bool $allTeams): array
    {
        $now = Carbon::today();
        $currentStart = $now->copy()->startOfMonth()->toDateString();
        $previousStart = $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $previousEnd = $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();

        $currentQuery = Payment::query()
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $currentStart);
        $this->applyTeamScope($currentQuery, $user, $allTeams, 'reports.view_all');

        $previousQuery = Payment::query()
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$previousStart, $previousEnd]);
        $this->applyTeamScope($previousQuery, $user, $allTeams, 'reports.view_all');

        $current = (float) ($currentQuery->sum('amount') ?: 0);
        $previous = (float) ($previousQuery->sum('amount') ?: 0);

        return [
            'total' => $current,
            'value' => $current,
            'previous' => $previous,
            'variation_pct' => $this->variationPercent($current, $previous),
            'variation_percent' => $this->variationPercent($current, $previous),
            'currency' => (string) ($user->account?->currency ?? 'EUR'),
        ];
    }

    /**
     * @return array{total:float,value:float,previous:float,variation_pct:?float,variation_percent:?float,currency:string,count:int}
     */
    private function kpiPipelineValue(User $user, bool $allTeams): array
    {
        $query = Deal::query();
        $this->applyTeamScope($query, $user, $allTeams, 'deals.view_all');

        $total = (float) ($query->sum('amount') ?: 0);
        $count = (int) $query->count();

        $currentStart = Carbon::today()->startOfMonth();
        $previousStart = $currentStart->copy()->subMonthNoOverflow();
        $previousEnd = $currentStart->copy()->subDay();

        $currentQuery = Deal::query()->where('created_at', '>=', $currentStart);
        $this->applyTeamScope($currentQuery, $user, $allTeams, 'deals.view_all');

        $previousQuery = Deal::query()->whereBetween('created_at', [$previousStart, $previousEnd]);
        $this->applyTeamScope($previousQuery, $user, $allTeams, 'deals.view_all');

        $currentWindow = (float) ($currentQuery->sum('amount') ?: 0);
        $previousWindow = (float) ($previousQuery->sum('amount') ?: 0);

        return [
            'total' => $total,
            'value' => $total,
            'previous' => $previousWindow,
            'variation_pct' => $this->variationPercent($currentWindow, $previousWindow),
            'variation_percent' => $this->variationPercent($currentWindow, $previousWindow),
            'currency' => (string) ($user->account?->currency ?? 'EUR'),
            'count' => $count,
        ];
    }

    /**
     * @return array{target:float,current:float,percentage:int,period:string,currency:string}
     */
    private function teamTargetProgress(User $user, bool $allTeams): array
    {
        $kpi = $this->kpiRevenueMtd($user, $allTeams);
        $features = (array) ($user->account?->features ?? []);
        $target = (float) (
            $features['dashboard_team_target']
            ?? (($features['dashboard']['team_target'] ?? null))
            ?? 150000
        );

        $target = $target > 0 ? $target : 150000;
        $current = (float) ($kpi['total'] ?? 0);
        $percentage = (int) round(($current / $target) * 100);
        $percentage = max(0, min(100, $percentage));

        return [
            'target' => $target,
            'current' => $current,
            'percentage' => $percentage,
            'period' => Carbon::today()->format('Y-m'),
            'currency' => (string) ($user->account?->currency ?? 'EUR'),
        ];
    }

    /** @return array{count:int} */
    private function tasksDueToday(User $user, bool $allTeams): array
    {
        $start = Carbon::today()->startOfDay();
        $end = Carbon::today()->endOfDay();

        $query = Activity::query()->whereNull('done_at')->whereBetween('due_at', [$start, $end]);
        $this->applyTeamScope($query, $user, $allTeams, 'activities.view_all');

        return ['count' => (int) $query->count()];
    }

    /** @return array{count:int} */
    private function dealsStagnant(User $user, bool $allTeams): array
    {
        $threshold = Carbon::now()->subDays(21);

        $query = Deal::query()
            ->whereNotIn('status', ['won', 'lost'])
            ->where('updated_at', '<', $threshold);
        $this->applyTeamScope($query, $user, $allTeams, 'deals.view_all');

        return [
            'count' => (int) $query->count(),
        ];
    }

    /** @return array{count:int} */
    private function invoicesOverdue(User $user, bool $allTeams): array
    {
        $query = Invoice::query()->where('status', 'overdue');
        $this->applyTeamScope($query, $user, $allTeams, 'invoices.view_all');

        return ['count' => (int) $query->count()];
    }

    /** @return array{items:list<array{id:string,name:string,amount:float,currency:?string}>} */
    private function priorityDeals(User $user, bool $allTeams): array
    {
        $query = Deal::query();
        $this->applyTeamScope($query, $user, $allTeams, 'deals.view_all');

        $items = $query->orderByDesc('amount')->limit(5)->get(['id', 'name', 'amount', 'currency'])
            ->map(static fn (Deal $deal): array => [
                'id' => (string) $deal->id,
                'name' => (string) $deal->name,
                'amount' => (float) $deal->amount,
                'currency' => $deal->currency,
            ])
            ->values()
            ->all();

        return ['items' => $items];
    }

    /** @return array{items:list<array{id:string,name:string,status:string,score:?int}>} */
    private function hotLeads(User $user, bool $allTeams): array
    {
        $query = Lead::query();
        $this->applyTeamScope($query, $user, $allTeams, 'leads.view_all');

        $items = $query->orderByDesc('score')->limit(5)->get(['id', 'name', 'status', 'score'])
            ->map(static fn (Lead $lead): array => [
                'id' => (string) $lead->id,
                'name' => (string) $lead->name,
                'status' => (string) $lead->status,
                'score' => $lead->score !== null ? (int) $lead->score : null,
            ])
            ->values()
            ->all();

        return ['items' => $items];
    }

    /**
     * @return array{range:string,currency:string,series:list<array{period:string,amount:float}>,total:float}
     */
    private function revenueTrend(User $user, bool $allTeams, int $limit): array
    {
        $start = Carbon::today()->startOfMonth()->subMonths($limit - 1);
        $payments = Payment::query()
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $start->toDateString());
        $this->applyTeamScope($payments, $user, $allTeams, 'reports.view_all');
        $rows = $payments->get(['paid_at', 'amount'])->map(static fn ($payment): array => [
            'paid_at' => Carbon::parse($payment->paid_at),
            'amount' => (float) $payment->amount,
        ]);

        $series = [];
        $cursor = $start->copy();
        for ($i = 0; $i < $limit; $i++) {
            $key = $cursor->format('Y-m');
            $amount = 0.0;
            foreach ($rows as $row) {
                if ($row['paid_at']->format('Y-m') === $key) {
                    $amount += (float) $row['amount'];
                }
            }
            $series[] = ['period' => $key, 'amount' => $amount];
            $cursor->addMonth()->startOfMonth();
        }

        return [
            'range' => 'month',
            'currency' => (string) ($user->account?->currency ?? 'EUR'),
            'series' => $series,
            'total' => (float) array_sum(array_map(static fn ($point): float => (float) $point['amount'], $series)),
        ];
    }

    /** @return array{buckets:array{current:float,d1_30:float,d31_60:float,d61_90:float,d90_plus:float},total:float} */
    private function arAging(User $user, bool $allTeams): array
    {
        $today = Carbon::today();
        $d30 = $today->copy()->subDays(30)->toDateString();
        $d60 = $today->copy()->subDays(60)->toDateString();
        $d90 = $today->copy()->subDays(90)->toDateString();

        $query = Invoice::query()
            ->whereIn('status', ['sent', 'overdue'])
            ->where('balance_due', '>', 0);

        $this->applyTeamScope($query, $user, $allTeams, 'reports.view_all');

        $rows = $query->get(['due_date', 'balance_due']);

        $buckets = [
            'current' => 0.0,
            'd1_30' => 0.0,
            'd31_60' => 0.0,
            'd61_90' => 0.0,
            'd90_plus' => 0.0,
        ];

        foreach ($rows as $invoice) {
            $due = $invoice->due_date ? Carbon::parse($invoice->due_date)->toDateString() : null;
            $amount = (float) $invoice->balance_due;
            if ($due === null || $due >= $today->toDateString()) {
                $buckets['current'] += $amount;
            } elseif ($due >= $d30) {
                $buckets['d1_30'] += $amount;
            } elseif ($due >= $d60) {
                $buckets['d31_60'] += $amount;
            } elseif ($due >= $d90) {
                $buckets['d61_90'] += $amount;
            } else {
                $buckets['d90_plus'] += $amount;
            }
        }

        return [
            'buckets' => $buckets,
            'total' => (float) array_sum($buckets),
        ];
    }

    /**
     * @return array{
     *   currency:string,
     *   total:float,
     *   items:list<array{owner_id:int,name:string,amount:float}>
     * }
     */
    private function pipelineByOwner(User $user, bool $allTeams): array
    {
        $query = Deal::query()
            ->whereNotNull('owner_id')
            ->selectRaw('owner_id, SUM(amount) as total');

        $this->applyTeamScope($query, $user, $allTeams, 'deals.view_all');

        $rows = $query
            ->groupBy('owner_id')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $ownerIds = $rows->pluck('owner_id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();

        $ownerNames = User::query()
            ->whereIn('id', $ownerIds)
            ->pluck('name', 'id');

        $items = $rows->map(static function ($row) use ($ownerNames): array {
            $ownerId = (int) $row->owner_id;
            return [
                'owner_id' => $ownerId,
                'name' => (string) ($ownerNames[$ownerId] ?? ('User #'.$ownerId)),
                'amount' => (float) $row->total,
            ];
        })->values()->all();

        return [
            'currency' => (string) ($user->account?->currency ?? 'EUR'),
            'total' => (float) array_sum(array_map(static fn (array $item): float => (float) $item['amount'], $items)),
            'items' => $items,
        ];
    }

    /** @return array{count:int} */
    private function agentPendingApprovals(User $user): array
    {
        $query = AgentAction::query()
            ->where('account_id', $user->account_id)
            ->where('requires_approval', true)
            ->where('status', 'proposed');

        return ['count' => (int) $query->count()];
    }

    /** @return array{type:string,title:string,description:string,action_label:string,action_url:string} */
    private function smartInsight(User $user, bool $allTeams): array
    {
        $overdueInvoices = $this->invoicesOverdue($user, $allTeams)['count'];
        $stagnantDeals = $this->dealsStagnant($user, $allTeams)['count'];
        $tasksToday = $this->tasksDueToday($user, $allTeams)['count'];

        if ($overdueInvoices > 3) {
            return [
                'type' => 'critical',
                'title' => sprintf('%d factures en retard', $overdueInvoices),
                'description' => 'Accélérer les relances pour réduire le risque de trésorerie.',
                'action_label' => 'Voir factures',
                'action_url' => '/invoices?status=overdue',
            ];
        }

        if ($stagnantDeals > 5) {
            $threshold = Carbon::now()->subDays(21);
            $query = Deal::query()
                ->whereNotIn('status', ['won', 'lost'])
                ->where('updated_at', '<', $threshold);
            $this->applyTeamScope($query, $user, $allTeams, 'deals.view_all');
            $amount = (float) ($query->sum('amount') ?: 0);

            return [
                'type' => 'warning',
                'title' => sprintf('%d opportunités stagnent depuis +21 jours', $stagnantDeals),
                'description' => sprintf('Valeur cumulée : %s %s', number_format($amount, 0, ',', ' '), $user->account?->currency ?? 'EUR'),
                'action_label' => 'Voir opportunités',
                'action_url' => '/deals?filter=stagnant',
            ];
        }

        if ($tasksToday > 5) {
            return [
                'type' => 'info',
                'title' => sprintf('%d tâches dues aujourd’hui', $tasksToday),
                'description' => 'Prioriser les tâches critiques pour éviter un retard opérationnel.',
                'action_label' => 'Voir tâches',
                'action_url' => '/activities?status=open',
            ];
        }

        return [
            'type' => 'positive',
            'title' => 'Pipeline sous contrôle',
            'description' => 'Aucun signal critique détecté. Conserver le rythme actuel.',
            'action_label' => 'Voir dashboard',
            'action_url' => '/',
        ];
    }

    /** @return array{score:int,status:string} */
    private function salesHealthScore(User $user, bool $allTeams): array
    {
        $invoicesOverdue = $this->invoicesOverdue($user, $allTeams)['count'];
        $dealsStagnant = $this->dealsStagnant($user, $allTeams)['count'];
        $tasksOverdue = $this->tasksOverdue($user, $allTeams)['count'];

        $revenueVariation = (float) ($this->kpiRevenueMtd($user, $allTeams)['variation_pct'] ?? 0);

        $score = 100;
        $score -= ($invoicesOverdue * 5);
        $score -= ($dealsStagnant * 3);
        $score -= ($tasksOverdue * 2);
        if ($revenueVariation > 0) {
            $score += min(10, (int) round($revenueVariation / 2));
        }

        $score = max(0, min(100, $score));

        return [
            'score' => (int) $score,
            'status' => $score >= 80 ? 'good' : ($score >= 50 ? 'moderate' : 'risk'),
        ];
    }

    /** @return array{count:int} */
    private function tasksOverdue(User $user, bool $allTeams): array
    {
        $query = Activity::query()
            ->whereNull('done_at')
            ->whereNotNull('due_at')
            ->where('due_at', '<', Carbon::today()->startOfDay());

        $this->applyTeamScope($query, $user, $allTeams, 'activities.view_all');

        return ['count' => (int) $query->count()];
    }

    private function variationPercent(float $current, float $previous): ?float
    {
        if ($previous <= 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function applyTeamScope(object $query, User $user, bool $allTeams, string $viewAllPermission): void
    {
        if (! ($allTeams && $user->can($viewAllPermission))) {
            $query->where('team_id', $user->team_id);
        }
    }
}
