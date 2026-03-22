<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Api\ApiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(name="Reports", description="Basic reporting endpoints (A/R aging, revenue)")
 * @OA\Schema(
 *   schema="RevenueBreakdownSeries",
 *   type="object",
 *   @OA\Property(property="id", type="string"),
 *   @OA\Property(property="label", type="string"),
 *   @OA\Property(property="values", type="array", @OA\Items(type="number", format="float")),
 *   @OA\Property(property="total", type="number", format="float")
 * )
 * @OA\Schema(
 *   schema="RevenueBreakdownResponse",
 *   type="object",
 *   @OA\Property(property="by", type="string", enum={"owner","team"}),
 *   @OA\Property(property="range", type="string", enum={"day","week","month"}),
 *   @OA\Property(property="currency", type="string"),
 *   @OA\Property(property="labels", type="array", @OA\Items(type="string")),
 *   @OA\Property(property="series", type="array", @OA\Items(ref="#/components/schemas/RevenueBreakdownSeries")),
 *   @OA\Property(property="totals", type="array", @OA\Items(type="number", format="float")),
 *   @OA\Property(property="total", type="number", format="float")
 * )
 * @OA\Schema(
 *   schema="RevenueDrilldownItem",
 *   type="object",
 *   @OA\Property(property="id", type="string"),
 *   @OA\Property(property="invoice_id", type="string"),
 *   @OA\Property(property="paid_at", type="string", format="date"),
 *   @OA\Property(property="amount", type="number", format="float"),
 *   @OA\Property(property="series", type="object",
 *     @OA\Property(property="id", type="string"),
 *     @OA\Property(property="label", type="string")
 *   )
 * )
 * @OA\Schema(
 *   schema="RevenueDrilldownResponse",
 *   type="object",
 *   @OA\Property(property="period", type="string"),
 *   @OA\Property(property="by", type="string", enum={"owner","team"}),
 *   @OA\Property(property="currency", type="string"),
 *   @OA\Property(property="items", type="array", @OA\Items(ref="#/components/schemas/RevenueDrilldownItem")),
 *   @OA\Property(property="totals", type="object", additionalProperties={"type":"number","format":"float"}),
 *   @OA\Property(property="total", type="number", format="float")
 * )
 */
class ReportsController extends Controller
{
    /**
     * @OA\Get(
     *   path="/api/v1/reports/ar-aging",
     *   tags={"Reports"},
     *   security={{"BearerAuth":{}}},
     *   summary="Accounts Receivable aging buckets",
     *   @OA\Parameter(name="all_teams", in="query", required=false, description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false)),
     *   @OA\Response(response=200, description="A/R aging buckets and totals")
     * )
     */
    public function arAging(Request $request): JsonResponse
    {
        $user = Auth::user();

        $today = Carbon::today()->toDateString();
        $acc = (string) $user?->account_id;
        $scope = $request->boolean('all_teams', false) ? 'all' : (string) $user?->team_id;
        $ver = (int) (\Cache::get('rep:ver:acc:'.$acc, 0) + ($scope !== 'all' ? \Cache::get('rep:ver:team:'.$scope, 0) : 0));
        $cacheKey = sprintf('rep:ar:%s:%s:%d', $acc, $scope, $ver);
        $payload = \Cache::remember($cacheKey, 300, function () use ($request, $user, $today) {
            $q = Invoice::query()
                ->whereIn('status', ['sent', 'overdue'])
                ->where('balance_due', '>', 0);

            if ($user && ! ($request->boolean('all_teams', false) && $user->can('reports.view_all'))) {
                $q->where('team_id', $user->team_id);
            }

            $d30 = Carbon::parse($today)->subDays(30)->toDateString();
            $d60 = Carbon::parse($today)->subDays(60)->toDateString();
            $d90 = Carbon::parse($today)->subDays(90)->toDateString();

            $row = $q->select([
                DB::raw(sprintf('SUM(CASE WHEN due_date IS NULL OR due_date >= "%s" THEN balance_due ELSE 0 END) AS current', $today)),
                DB::raw(sprintf('SUM(CASE WHEN due_date < "%s" AND due_date >= "%s" THEN balance_due ELSE 0 END) AS d1_30', $today, $d30)),
                DB::raw(sprintf('SUM(CASE WHEN due_date < "%s" AND due_date >= "%s" THEN balance_due ELSE 0 END) AS d31_60', $d30, $d60)),
                DB::raw(sprintf('SUM(CASE WHEN due_date < "%s" AND due_date >= "%s" THEN balance_due ELSE 0 END) AS d61_90', $d60, $d90)),
                DB::raw(sprintf('SUM(CASE WHEN due_date < "%s" THEN balance_due ELSE 0 END) AS d90_plus', $d90)),
            ])->first();

            $buckets = [
                'current' => (float) ($row?->current ?? 0),
                'd1_30' => (float) ($row?->d1_30 ?? 0),
                'd31_60' => (float) ($row?->d31_60 ?? 0),
                'd61_90' => (float) ($row?->d61_90 ?? 0),
                'd90_plus' => (float) ($row?->d90_plus ?? 0),
            ];
            $total = array_sum($buckets);
            return ['buckets' => $buckets, 'total' => (float) $total];
        });

        return ApiService::response(['message' => 'A/R aging', 'data' => $payload]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/reports/revenue",
     *   tags={"Reports"},
     *   security={{"BearerAuth":{}}},
     *   summary="Revenue time series aggregated by period",
     *   @OA\Parameter(name="range", in="query", required=false, description="Aggregation range: day|week|month", @OA\Schema(type="string", enum={"day","week","month"}, default="month")),
     *   @OA\Parameter(name="limit", in="query", required=false, description="Number of periods to return (1-24)", @OA\Schema(type="integer", minimum=1, maximum=24, default=6)),
     *   @OA\Parameter(name="all_teams", in="query", required=false, description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false)),
     *   @OA\Response(response=200, description="Revenue series by period and totals")
     * )
     */
    public function revenue(Request $request): JsonResponse
    {
        $user = Auth::user();

        $range = strtolower((string) $request->query('range', 'month'));
        if (! in_array($range, ['day','week','month'], true)) {
            $range = 'month';
        }
        $limit = max(1, min((int) $request->query('limit', 6), 24));

        $start = match ($range) {
            'day' => Carbon::today()->subDays($limit - 1),
            'week' => Carbon::today()->startOfWeek()->subWeeks($limit - 1),
            default => Carbon::today()->startOfMonth()->subMonths($limit - 1),
        };

        $payments = Payment::query()
            ->where('account_id', $user?->account_id)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $start->toDateString());

        if ($user && ! ($request->boolean('all_teams', false) && $user->can('reports.view_all'))) {
            $payments->where('team_id', $user->team_id);
        }

        // Aggregate in PHP to stay compatible with SQLite/MySQL/Postgres
        $paymentsRows = $payments->get(['paid_at', 'amount'])->map(fn ($p) => [
            'paid_at' => Carbon::parse($p->paid_at),
            'amount' => (float) $p->amount,
        ]);

        $series = [];
        $cursor = $start->copy();
        for ($i = 0; $i < $limit; $i++) {
            $key = match ($range) {
                'day' => $cursor->format('Y-m-d'),
                'week' => $cursor->format('oW'),
                default => $cursor->format('Y-m'),
            };

            $label = match ($range) {
                'day' => $cursor->format('Y-m-d'),
                'week' => $cursor->startOfWeek()->format('Y-m-d'),
                default => $cursor->format('Y-m'),
            };

            $amount = 0.0;
            foreach ($paymentsRows as $row) {
                $rowKey = match ($range) {
                    'day' => $row['paid_at']->format('Y-m-d'),
                    'week' => $row['paid_at']->format('oW'),
                    default => $row['paid_at']->format('Y-m'),
                };
                if ($rowKey === $key) {
                    $amount += (float) $row['amount'];
                }
            }

            $series[] = ['period' => $label, 'amount' => $amount];

            match ($range) {
                'day' => $cursor->addDay(),
                'week' => $cursor->addWeek()->startOfWeek(),
                default => $cursor->addMonth()->startOfMonth(),
            };
        }

        $acc = (string) $user?->account_id;
        $scope = $request->boolean('all_teams', false) ? 'all' : (string) $user?->team_id;
        $ver = (int) (\Cache::get('rep:ver:acc:'.$acc, 0) + ($scope !== 'all' ? \Cache::get('rep:ver:team:'.$scope, 0) : 0));
        $cacheKey = sprintf('rep:rev:%s:%s:%s:%d:%d', $acc, $scope, $range, $limit, $ver);
        $payload = \Cache::remember($cacheKey, 300, function () use ($series, $range, $user) {
            $total = array_sum(array_map(static fn ($p) => (float) $p['amount'], $series));
            $currency = $user?->account?->currency ?? 'EUR';
            return [
                'range' => $range,
                'currency' => $currency,
                'series' => $series,
                'total' => (float) $total,
            ];
        });

        return ApiService::response(['message' => 'Revenue series', 'data' => $payload]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/reports/revenue-breakdown",
     *   tags={"Reports"},
     *   security={{"BearerAuth":{}}},
     *   summary="Revenue time series breakdown by owner or team",
     *   @OA\Parameter(name="by", in="query", required=false, description="Group by: owner|team", @OA\Schema(type="string", enum={"owner","team"}, default="owner")),
     *   @OA\Parameter(name="range", in="query", required=false, description="Aggregation range: day|week|month", @OA\Schema(type="string", enum={"day","week","month"}, default="month")),
     *   @OA\Parameter(name="limit", in="query", required=false, description="Number of periods to return (1-24)", @OA\Schema(type="integer", minimum=1, maximum=24, default=6)),
     *   @OA\Parameter(name="all_teams", in="query", required=false, description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false)),
     *   @OA\Response(response=200, description="Revenue breakdown by series and period", @OA\JsonContent(ref="#/components/schemas/RevenueBreakdownResponse"))
     * )
     */
    public function revenueBreakdown(Request $request): JsonResponse
    {
        $user = Auth::user();

        $by = strtolower((string) $request->query('by', 'owner'));
        if (! in_array($by, ['owner', 'team'], true)) {
            $by = 'owner';
        }

        $range = strtolower((string) $request->query('range', 'month'));
        if (! in_array($range, ['day','week','month'], true)) {
            $range = 'month';
        }
        $limit = max(1, min((int) $request->query('limit', 6), 24));

        $start = match ($range) {
            'day' => Carbon::today()->subDays($limit - 1),
            'week' => Carbon::today()->startOfWeek()->subWeeks($limit - 1),
            default => Carbon::today()->startOfMonth()->subMonths($limit - 1),
        };

        // Join payments to invoices to attribute revenue to owner/team
        $payments = Payment::query()
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->where('payments.account_id', $user?->account_id)
            ->whereNotNull('payments.paid_at')
            ->where('payments.paid_at', '>=', $start->toDateString());

        if ($user && ! ($request->boolean('all_teams', false) && $user->can('reports.view_all'))) {
            $payments->where('payments.team_id', $user->team_id);
        }

        $rows = $payments->get([
            'payments.paid_at',
            'payments.amount',
            'payments.team_id as pay_team_id',
            'invoices.owner_id as owner_id',
            'invoices.team_id as invoice_team_id',
        ])->map(static function ($row) {
            return [
                'paid_at' => Carbon::parse($row->paid_at),
                'amount' => (float) $row->amount,
                // Prefer authoritative team from payments, fallback to invoice team
                'team_id' => $row->pay_team_id ?: $row->invoice_team_id,
                'owner_id' => $row->owner_id,
            ];
        });

        // Prepare period labels in chronological order
        $labels = [];
        $cursor = $start->copy();
        for ($i = 0; $i < $limit; $i++) {
            $labels[] = match ($range) {
                'day' => $cursor->format('Y-m-d'),
                'week' => $cursor->startOfWeek()->format('Y-m-d'),
                default => $cursor->format('Y-m'),
            };

            match ($range) {
                'day' => $cursor->addDay(),
                'week' => $cursor->addWeek()->startOfWeek(),
                default => $cursor->addMonth()->startOfMonth(),
            };
        }

        // Index rows by series key and period
        $seriesMap = [];
        foreach ($rows as $r) {
            $periodKey = match ($range) {
                'day' => $r['paid_at']->format('Y-m-d'),
                'week' => $r['paid_at']->format('o-\WW'),
                default => $r['paid_at']->format('Y-m'),
            };
            $key = $by === 'team' ? ('team:'.$r['team_id']) : ('owner:'.$r['owner_id']);
            $seriesMap[$key][$periodKey] = ($seriesMap[$key][$periodKey] ?? 0.0) + (float) $r['amount'];
        }

        // Resolve labels (names) for owners/teams
        $keys = array_keys($seriesMap);
        $ownerIds = [];
        $teamIds = [];
        foreach ($keys as $k) {
            if (str_starts_with($k, 'owner:')) {
                $ownerIds[] = (int) substr($k, 6);
            } elseif (str_starts_with($k, 'team:')) {
                $teamIds[] = substr($k, 5);
            }
        }

        $ownerNames = [];
        if (! empty($ownerIds)) {
            $ownerNames = \App\Models\User::query()
                ->whereIn('id', $ownerIds)
                ->pluck('name', 'id')
                ->all();
        }
        $teamNames = [];
        if (! empty($teamIds)) {
            $teamNames = \App\Models\Team::query()
                ->whereIn('id', $teamIds)
                ->pluck('name', 'id')
                ->all();
        }

        // Build normalized series aligned to labels
        $series = [];
        $totalsByPeriod = array_fill(0, count($labels), 0.0);
        foreach ($seriesMap as $key => $periodToAmount) {
            $label = $key;
            if (str_starts_with($key, 'owner:')) {
                $oid = (int) substr($key, 6);
                $label = $ownerNames[$oid] ?? $key;
            } elseif (str_starts_with($key, 'team:')) {
                $tid = substr($key, 5);
                $label = $teamNames[$tid] ?? $key;
            }

            $values = [];
            foreach ($labels as $idx => $periodLabel) {
                // For weekly labels, we compared against o-\WW; use same format in labels map
                $lookupKey = $periodLabel;
                if ($range === 'week') {
                    // Convert label date (start of week) to ISO week representation
                    $lookupKey = Carbon::parse($periodLabel)->format('o-\WW');
                }
                $amount = (float) ($periodToAmount[$lookupKey] ?? 0.0);
                $values[] = $amount;
                $totalsByPeriod[$idx] += $amount;
            }

            $series[] = [
                'id' => $key,
                'label' => $label,
                'values' => $values,
                'total' => array_sum($values),
            ];
        }

        // Sort series by total desc for stability
        usort($series, static fn ($a, $b) => ($b['total'] <=> $a['total']));

        $currency = $user?->account?->currency ?? 'EUR';
        $overall = array_sum($totalsByPeriod);

        $acc = (string) $user?->account_id;
        $scope = $request->boolean('all_teams', false) ? 'all' : (string) $user?->team_id;
        $ver = (int) (\Cache::get('rep:ver:acc:'.$acc, 0) + ($scope !== 'all' ? \Cache::get('rep:ver:team:'.$scope, 0) : 0));
        $cacheKey = sprintf('rep:revbd:%s:%s:%s:%d:%s:%d', $acc, $scope, $range, $limit, $by, $ver);
        $payload = \Cache::remember($cacheKey, 300, function () use ($by, $range, $currency, $labels, $series, $totalsByPeriod, $overall) {
            return [
                'by' => $by,
                'range' => $range,
                'currency' => $currency,
                'labels' => $labels,
                'series' => $series,
                'totals' => array_map(static fn ($v) => (float) $v, $totalsByPeriod),
                'total' => (float) $overall,
            ];
        });

        return ApiService::response(['message' => 'Revenue breakdown', 'data' => $payload]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/reports/revenue-drilldown",
     *   tags={"Reports"},
     *   security={{"BearerAuth":{}}},
     *   summary="Drill-down list of payments for a given period, grouped by owner/team",
     *   @OA\Parameter(name="by", in="query", required=false, description="Group by: owner|team", @OA\Schema(type="string", enum={"owner","team"}, default="owner")),
     *   @OA\Parameter(name="period", in="query", required=true, description="Period key (YYYY-MM)", @OA\Schema(type="string")),
     *   @OA\Parameter(name="all_teams", in="query", required=false, description="Voir toutes équipes (si permission)", @OA\Schema(type="boolean", default=false)),
     *   @OA\Response(response=200, description="List of payments and totals", @OA\JsonContent(ref="#/components/schemas/RevenueDrilldownResponse"))
     * )
     */
    public function revenueDrilldown(Request $request): JsonResponse
    {
        $user = Auth::user();

        $by = strtolower((string) $request->query('by', 'owner'));
        if (! in_array($by, ['owner', 'team'], true)) {
            $by = 'owner';
        }
        $period = (string) $request->query('period', '');
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            return ApiService::response(['message' => 'Invalid period (expected YYYY-MM)'], 422);
        }
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $q = Payment::query()
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->where('payments.account_id', $user?->account_id)
            ->whereNotNull('payments.paid_at')
            ->whereBetween('payments.paid_at', [$start->toDateString(), $end->toDateString()]);

        if ($user && ! ($request->boolean('all_teams', false) && $user->can('reports.view_all'))) {
            $q->where('payments.team_id', $user->team_id);
        }

        $rows = $q->get([
            'payments.id as id',
            'payments.amount',
            'payments.paid_at',
            'payments.invoice_id',
            'payments.team_id as pay_team_id',
            'invoices.owner_id as owner_id',
            'invoices.team_id as invoice_team_id',
        ]);

        $ownerIds = $rows->pluck('owner_id')->filter()->unique()->values();
        $teamIds = $rows->pluck('pay_team_id')->filter()->unique()->values();
        $ownerNames = [];
        if ($ownerIds->count() > 0) {
            $ownerNames = \App\Models\User::query()->whereIn('id', $ownerIds)->pluck('name', 'id')->all();
        }
        $teamNames = [];
        if ($teamIds->count() > 0) {
            $teamNames = \App\Models\Team::query()->whereIn('id', $teamIds)->pluck('name', 'id')->all();
        }

        $items = [];
        $totals = [];
        foreach ($rows as $r) {
            $seriesId = $by === 'team' ? ('team:'.($r->pay_team_id ?: $r->invoice_team_id)) : ('owner:'.$r->owner_id);
            $seriesLabel = $seriesId;
            if (str_starts_with($seriesId, 'owner:')) {
                $oid = (int) substr($seriesId, 6);
                $seriesLabel = $ownerNames[$oid] ?? $seriesId;
            } elseif (str_starts_with($seriesId, 'team:')) {
                $tid = substr($seriesId, 5);
                $seriesLabel = $teamNames[$tid] ?? $seriesId;
            }
            $items[] = [
                'id' => (string) $r->id,
                'amount' => (float) $r->amount,
                'paid_at' => Carbon::parse($r->paid_at)->toDateString(),
                'invoice_id' => (string) $r->invoice_id,
                'series' => [
                    'id' => $seriesId,
                    'label' => $seriesLabel,
                ],
            ];
            $totals[$seriesLabel] = ($totals[$seriesLabel] ?? 0.0) + (float) $r->amount;
        }

        $currency = $user?->account?->currency ?? 'EUR';
        $overall = array_sum($totals);

        return ApiService::response(['message' => 'Revenue drill-down', 'data' => [
            'period' => $period,
            'by' => $by,
            'currency' => $currency,
            'items' => $items,
            'totals' => $totals,
            'total' => (float) $overall,
        ]]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/reports/export",
     *   tags={"Reports"},
     *   security={{"BearerAuth":{}}},
     *   summary="Export CSV for a given report type",
     *   @OA\Parameter(name="type", in="query", required=true, @OA\Schema(type="string", enum={"revenue_breakdown"})),
     *   @OA\Parameter(name="by", in="query", required=false, @OA\Schema(type="string", enum={"owner","team"})),
     *   @OA\Parameter(name="period", in="query", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="CSV content", @OA\MediaType(mediaType="text/csv"))
     * )
     */
    public function export(Request $request)
    {
        $user = Auth::user();

        $type = (string) $request->query('type', '');
        if ($type !== 'revenue_breakdown') {
            return ApiService::response(['message' => 'Unsupported type'], 422);
        }
        $by = strtolower((string) $request->query('by', 'owner'));
        if (! in_array($by, ['owner','team'], true)) {
            $by = 'owner';
        }
        $period = (string) $request->query('period', '');
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            return ApiService::response(['message' => 'Invalid period (expected YYYY-MM)'], 422);
        }
        // Reuse drilldown data shape
        $dr = $this->revenueDrilldown($request);
        $payload = $dr->getData(true);
        if (!isset($payload['data']['items']) || !is_array($payload['data']['items'])) {
            return ApiService::response(['message' => 'No data'], 200);
        }
        $rows = $payload['data']['items'];
        $out = fopen('php://temp', 'w+');
        fputcsv($out, ['invoice_id','paid_at','amount','group_by','group_label']);
        foreach ($rows as $row) {
            fputcsv($out, [
                (string) $row['invoice_id'],
                (string) $row['paid_at'],
                (string) $row['amount'],
                $by,
                (string) ($row['series']['label'] ?? ''),
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out) ?: '';
        fclose($out);

        $filename = sprintf('revenue_%s_%s.csv', $by, str_replace([':','/','\\'], '-', $period));
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
