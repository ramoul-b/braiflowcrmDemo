<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AgentAction;
use App\Models\AgentActionApproval;
use App\Models\AgentRun;
use App\Models\AiRequest;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(name="AI Admin", description="AI usage analytics")
 */
class AdminAiController extends Controller
{
    /**
     * @OA\Get(
     *   path="/api/v1/admin/ai/usage",
     *   tags={"AI Admin"},
     *   summary="AI usage analytics",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="days", in="query", @OA\Schema(type="integer", example=30)),
     *   @OA\Response(response=200, description="AI usage metrics",
     *     @OA\JsonContent(example={
     *       "message":"AI usage",
     *       "data":{
     *         "totals":{"requests":12,"tokens":420,"cost_usd":0.12,"avg_duration_ms":180},
     *         "by_action":{{"action":"summary","requests":8}},
     *         "recent":{{"id":1,"action":"summary","model":"openai/gpt-4o-mini","tokens":42,"cost_usd":0.01,"status":"success"}},
     *         "daily":{{"day":"2026-01-01","requests":3,"tokens":120,"cost_usd":0.02}}
     *       }
     *     })
     *   )
     * )
     */
    public function usage(Request $request): JsonResponse
    {
        $user = $request->user();
        $days = (int) $request->query('days', 30);
        $days = max(1, min($days, 365));
        $since = now()->subDays($days);

        $base = AiRequest::query()
            ->where('account_id', $user->account_id)
            ->where('created_at', '>=', $since);

        $totals = $base->clone()
            ->select([
                DB::raw('COUNT(*) as requests'),
                DB::raw('COALESCE(SUM(tokens),0) as tokens'),
                DB::raw('COALESCE(SUM(cost_usd),0) as cost_usd'),
                DB::raw('COALESCE(AVG(duration_ms),0) as avg_duration_ms'),
            ])->first();

        $byAction = $base->clone()
            ->select(['action', DB::raw('COUNT(*) as requests')])
            ->groupBy('action')
            ->orderByDesc('requests')
            ->get();

        $recent = $base->clone()
            ->orderByDesc('created_at')
            ->limit(20)
            ->get([
                'id', 'action', 'model', 'tokens', 'cost_usd', 'status', 'duration_ms', 'created_at',
            ]);

        $daily = $base->clone()
            ->select([
                DB::raw('DATE(created_at) as day'),
                DB::raw('COUNT(*) as requests'),
                DB::raw('COALESCE(SUM(tokens),0) as tokens'),
                DB::raw('COALESCE(SUM(cost_usd),0) as cost_usd'),
            ])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $agentRunsBase = AgentRun::query()
            ->where('agent_runs.account_id', $user->account_id)
            ->where('agent_runs.created_at', '>=', $since);

        $agentRunTotals = $agentRunsBase->clone()
            ->select([
                DB::raw('COUNT(*) as runs'),
                DB::raw('SUM(CASE WHEN status = "success" THEN 1 ELSE 0 END) as success_runs'),
                DB::raw('COALESCE(SUM(cost_tokens),0) as cost_tokens'),
            ])->first();

        $approvalsPending = AgentAction::query()
            ->where('account_id', $user->account_id)
            ->where('created_at', '>=', $since)
            ->where('requires_approval', true)
            ->where('status', 'proposed')
            ->count();

        $approvalsDecided = AgentActionApproval::query()
            ->where('account_id', $user->account_id)
            ->where('created_at', '>=', $since)
            ->count();

        $topAgents = $agentRunsBase->clone()
            ->join('agents', 'agents.id', '=', 'agent_runs.agent_id')
            ->select([
                'agent_runs.agent_id',
                'agents.name as agent_name',
                DB::raw('COUNT(*) as runs'),
                DB::raw('SUM(CASE WHEN agent_runs.status = "success" THEN 1 ELSE 0 END) as success_runs'),
                DB::raw('COALESCE(SUM(agent_runs.cost_tokens),0) as cost_tokens'),
            ])
            ->groupBy('agent_runs.agent_id', 'agents.name')
            ->orderByDesc('runs')
            ->limit(5)
            ->get()
            ->map(function ($row): array {
                $runs = (int) ($row->runs ?? 0);
                $successRuns = (int) ($row->success_runs ?? 0);
                return [
                    'agent_id' => (string) $row->agent_id,
                    'name' => (string) $row->agent_name,
                    'runs' => $runs,
                    'success_runs' => $successRuns,
                    'success_rate' => $runs > 0 ? round(($successRuns / $runs) * 100, 2) : 0.0,
                    'cost_tokens' => (int) ($row->cost_tokens ?? 0),
                ];
            })
            ->values();

        $totalAgentRuns = (int) ($agentRunTotals?->runs ?? 0);
        $totalSuccessRuns = (int) ($agentRunTotals?->success_runs ?? 0);
        $agentSuccessRate = $totalAgentRuns > 0 ? round(($totalSuccessRuns / $totalAgentRuns) * 100, 2) : 0.0;

        return ApiService::response([
            'message' => 'AI usage',
            'data' => [
                'totals' => [
                    'requests' => (int) ($totals?->requests ?? 0),
                    'tokens' => (int) ($totals?->tokens ?? 0),
                    'cost_usd' => (float) ($totals?->cost_usd ?? 0),
                    'avg_duration_ms' => (int) ($totals?->avg_duration_ms ?? 0),
                ],
                'by_action' => $byAction,
                'recent' => $recent,
                'daily' => $daily,
                'agents' => [
                    'runs' => $totalAgentRuns,
                    'success_runs' => $totalSuccessRuns,
                    'success_rate' => $agentSuccessRate,
                    'approvals_pending' => (int) $approvalsPending,
                    'approvals_decided' => (int) $approvalsDecided,
                    'cost_tokens' => (int) ($agentRunTotals?->cost_tokens ?? 0),
                    'top_agents' => $topAgents,
                ],
            ],
        ]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/admin/ai/usage/export",
     *   tags={"AI Admin"},
     *   summary="Export AI usage (CSV)",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="days", in="query", @OA\Schema(type="integer", example=30)),
     *   @OA\Response(response=200, description="CSV export")
     * )
     */
    public function export(Request $request)
    {
        $user = $request->user();
        $days = (int) $request->query('days', 30);
        $days = max(1, min($days, 365));
        $since = now()->subDays($days);

        $rows = AiRequest::query()
            ->where('account_id', $user->account_id)
            ->where('created_at', '>=', $since)
            ->orderByDesc('created_at')
            ->get(['id', 'action', 'model', 'tokens', 'cost_usd', 'duration_ms', 'status', 'error_message', 'created_at']);

        $filename = 'ai-usage-'.$since->format('Ymd').'-'.now()->format('Ymd').'.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id','action','model','tokens','cost_usd','duration_ms','status','error_message','created_at']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->id,
                    $row->action,
                    $row->model,
                    $row->tokens,
                    $row->cost_usd,
                    $row->duration_ms,
                    $row->status,
                    $row->error_message,
                    optional($row->created_at)->toISOString(),
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
