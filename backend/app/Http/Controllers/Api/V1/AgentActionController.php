<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AgentAction;
use App\Models\AgentActionApproval;
use App\Models\AuditLog;
use App\Services\Api\ApiService;
use App\Services\AgentActionScoringService;
use App\Services\Features\FeatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * @OA\Tag(name="Agent Actions", description="Agent action approvals")
 */
class AgentActionController extends Controller
{
    /**
     * @OA\Get(
     *   path="/api/v1/agent-actions",
     *   tags={"Agent Actions"},
     *   summary="List agent actions (approval inbox)",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="status", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="agent_id", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="action_type", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="q", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Agent actions retrieved")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $scoring = app(AgentActionScoringService::class);
        $query = AgentAction::query()
            ->with(['agent:id,name', 'approvals'])
            ->where('account_id', $user->account_id);

        if ($request->filled('status')) {
            $status = (string) $request->query('status');
            if (in_array($status, ['proposed', 'approved', 'rejected', 'executed'], true)) {
                $query->where('status', $status);
            }
        } else {
            $query->where('status', 'proposed');
        }

        if ($request->filled('agent_id')) {
            $query->where('agent_id', (string) $request->query('agent_id'));
        }

        if ($request->filled('action_type')) {
            $query->where('action_type', (string) $request->query('action_type'));
        }

        if ($request->filled('requires_approval')) {
            $query->where('requires_approval', filter_var($request->query('requires_approval'), FILTER_VALIDATE_BOOL));
        }

        if ($request->filled('q')) {
            $search = (string) $request->query('q');
            $query->where(function ($inner) use ($search): void {
                $inner->where('action_type', 'like', '%'.$search.'%')
                    ->orWhere('id', 'like', '%'.$search.'%')
                    ->orWhereHas('agent', function ($agentQuery) use ($search): void {
                        $agentQuery->where('name', 'like', '%'.$search.'%');
                    });
            });
        }

        $sort = (string) $request->query('sort', '-created_at');
        $desc = str_starts_with($sort, '-');
        $field = ltrim($sort, '-');
        if (! in_array($field, ['created_at', 'updated_at', 'action_type', 'status'], true)) {
            $field = 'created_at';
        }
        $query->orderBy($field, $desc ? 'desc' : 'asc');

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $items = $query->paginate($perPage);
        $rows = collect($items->items())
            ->map(function (AgentAction $action) use ($scoring): array {
                return array_merge($action->toArray(), [
                    'score_json' => $scoring->scoreAction($action),
                ]);
            })
            ->values()
            ->all();

        return ApiService::response([
            'message' => 'Agent actions retrieved successfully',
            'data' => [
                'data' => $rows,
                'meta' => [
                    'current_page' => $items->currentPage(),
                    'per_page' => $items->perPage(),
                    'total' => $items->total(),
                    'last_page' => $items->lastPage(),
                ],
            ],
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/agent-actions/{id}/approve",
     *   tags={"Agent Actions"},
     *   summary="Approve an agent action",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\RequestBody(@OA\JsonContent(example={"comment":"Looks good"})),
     *   @OA\Response(response=200, description="Action approved",
     *     @OA\JsonContent(example={
     *       "message":"Action approved successfully",
     *       "data":{"id":"01hy...","status":"approved","action_type":"send_email"}
     *     })
     *   )
     * )
     */
    public function approve(Request $request, AgentAction $action): JsonResponse
    {
        $user = $request->user();
        if ($action->account_id !== $user->account_id) {
            return ApiService::response(['message' => 'Action not found'], 404);
        }
        if (! $action->requires_approval) {
            return ApiService::response([
                'message' => 'Action does not require approval',
            ], 409);
        }
        if (! $this->canTransition($action->status, 'approved')) {
            return $this->transitionError('Action cannot be approved in its current state');
        }

        $data = $request->validate([
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $fromStatus = (string) $action->status;
        $payload = DB::transaction(function () use ($action, $user, $data): array {
            $action->update(['status' => 'approved']);
            $approval = AgentActionApproval::query()->create([
                'agent_action_id' => $action->id,
                'account_id' => $action->account_id,
                'approved_by' => $user->id,
                'decision' => 'approved',
                'comment' => $data['comment'] ?? null,
                'decided_at' => now(),
            ]);

            return ['status' => 'approved', 'action' => $action->fresh('approvals'), 'approval' => $approval];
        });

        $this->audit($user, 'agent.action.approved', $action, $this->buildActionAuditProperties($action, [
            'from_status' => $fromStatus,
            'to_status' => 'approved',
            'decision' => 'approved',
            'approved_by' => $payload['approval']->approved_by,
            'approved_at' => optional($payload['approval']->decided_at)->toISOString(),
        ]));

        return ApiService::response([
            'message' => $payload['status'] === 'approved' ? 'Action approved successfully' : 'Action retrieved successfully',
            'data' => $payload['action'],
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/agent-actions/{id}/reject",
     *   tags={"Agent Actions"},
     *   summary="Reject an agent action",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\RequestBody(@OA\JsonContent(example={"comment":"Not relevant"})),
     *   @OA\Response(response=200, description="Action rejected",
     *     @OA\JsonContent(example={
     *       "message":"Action rejected successfully",
     *       "data":{"id":"01hy...","status":"rejected","action_type":"send_email"}
     *     })
     *   )
     * )
     */
    public function reject(Request $request, AgentAction $action): JsonResponse
    {
        $user = $request->user();
        if ($action->account_id !== $user->account_id) {
            return ApiService::response(['message' => 'Action not found'], 404);
        }
        if (! $action->requires_approval) {
            return ApiService::response([
                'message' => 'Action does not require approval',
            ], 409);
        }
        if (! $this->canTransition($action->status, 'rejected')) {
            return $this->transitionError('Action cannot be rejected in its current state');
        }

        $data = $request->validate([
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $fromStatus = (string) $action->status;
        $payload = DB::transaction(function () use ($action, $user, $data): array {
            $action->update(['status' => 'rejected']);
            $approval = AgentActionApproval::query()->create([
                'agent_action_id' => $action->id,
                'account_id' => $action->account_id,
                'approved_by' => $user->id,
                'decision' => 'rejected',
                'comment' => $data['comment'] ?? null,
                'decided_at' => now(),
            ]);

            return ['status' => 'rejected', 'action' => $action->fresh('approvals'), 'approval' => $approval];
        });

        $this->audit($user, 'agent.action.rejected', $action, $this->buildActionAuditProperties($action, [
            'from_status' => $fromStatus,
            'to_status' => 'rejected',
            'decision' => 'rejected',
            'approved_by' => $payload['approval']->approved_by,
            'approved_at' => optional($payload['approval']->decided_at)->toISOString(),
        ]));

        return ApiService::response([
            'message' => $payload['status'] === 'rejected' ? 'Action rejected successfully' : 'Action retrieved successfully',
            'data' => $payload['action'],
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/agent-actions/{id}/execute",
     *   tags={"Agent Actions"},
     *   summary="Execute an approved agent action",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Action executed")
     * )
     */
    public function execute(Request $request, AgentAction $action): JsonResponse
    {
        $user = $request->user();
        if ($action->account_id !== $user->account_id) {
            return ApiService::response(['message' => 'Action not found'], 404);
        }

        $limits = app(FeatureService::class)->limits('agents_ai_auto', $user->account);
        $blockedActionTypes = collect((array) ($limits['blocked_action_types'] ?? []))
            ->map(fn ($item): string => (string) $item)
            ->filter(fn (string $item): bool => $item !== '')
            ->values()
            ->all();
        if (in_array((string) $action->action_type, $blockedActionTypes, true)) {
            $this->audit($user, 'agent.action.execute.blocked', $action, $this->buildActionAuditProperties($action, [
                'reason' => 'blocked_action_type',
                'blocked_action_types' => $blockedActionTypes,
            ]));

            return ApiService::response([
                'message' => 'This action type is blocked for auto execution.',
                'errors' => [
                    ['path' => 'action_type', 'code' => 'AUTO_ACTION_BLOCKED', 'message' => 'This action type is blocked for auto execution.'],
                ],
            ], 422);
        }

        $dailyMax = (int) ($limits['daily_max_auto_exec'] ?? 0);
        if ($dailyMax > 0) {
            $now = now();
            $secondsUntilEndOfDay = max(1, $now->copy()->endOfDay()->diffInSeconds($now));
            $dailyKey = sprintf('agent_auto_daily:%s:%s', (string) $user->account_id, $now->format('Ymd'));
            if (RateLimiter::tooManyAttempts($dailyKey, $dailyMax)) {
                $retryAfter = RateLimiter::availableIn($dailyKey);
                return ApiService::response([
                    'message' => 'Daily auto-execution limit reached.',
                    'errors' => [
                        ['path' => 'execute', 'code' => 'DAILY_LIMIT_EXCEEDED', 'message' => 'Daily auto-execution limit reached.'],
                    ],
                    'quota' => [
                        'key' => 'daily_max_auto_exec',
                        'max' => $dailyMax,
                        'retry_after' => $retryAfter,
                    ],
                    'retry_after' => $retryAfter,
                ], 429);
            }
            RateLimiter::hit($dailyKey, $secondsUntilEndOfDay);
        }

        $data = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:191'],
        ]);

        $providedKey = trim((string) ($data['idempotency_key'] ?? ''));
        $resolvedKey = $providedKey !== ''
            ? $providedKey
            : (string) ($action->idempotency_key ?: 'agent-action:'.$action->id);

        if (! empty($action->idempotency_key) && $providedKey !== '' && $providedKey !== $action->idempotency_key) {
            return ApiService::response([
                'message' => 'Idempotency key does not match this action.',
                'errors' => [
                    ['path' => 'idempotency_key', 'code' => 'IDEMPOTENCY_KEY_MISMATCH', 'message' => 'Idempotency key does not match this action.'],
                ],
            ], 422);
        }

        $lockKey = sprintf(
            'agent-action:execute:%s:%s',
            (string) $action->id,
            sha1($resolvedKey)
        );
        $lock = Cache::lock($lockKey, 15);
        if (! $lock->get()) {
            return ApiService::response([
                'message' => 'Execution already in progress for this idempotency key.',
                'errors' => [
                    ['path' => 'idempotency_key', 'code' => 'EXECUTION_IN_PROGRESS', 'message' => 'Execution already in progress.'],
                ],
            ], 409);
        }

        try {
            $action->refresh();

            if (empty($action->idempotency_key)) {
                $action->idempotency_key = $resolvedKey;
                $action->save();
            }

            if ($action->status === 'executed') {
                $this->audit($user, 'agent.action.execute.replayed', $action, $this->buildActionAuditProperties($action, [
                    'idempotency_key' => $resolvedKey,
                    'status' => 'executed',
                ]));

                return ApiService::response([
                    'message' => 'Action already executed (idempotent replay)',
                    'data' => array_merge(
                        ['idempotent_replay' => true],
                        ['action' => $action->fresh('approvals')->toArray()]
                    ),
                ]);
            }

            if ($action->requires_approval && $action->status !== 'approved') {
                return ApiService::response([
                    'message' => 'Approval required before execution',
                    'errors' => [
                        ['path' => 'status', 'code' => 'APPROVAL_REQUIRED', 'message' => 'Action must be approved before execution.'],
                    ],
                ], 422);
            }

            if (! $this->canTransition($action->status, 'executed')) {
                return $this->transitionError('Action cannot be executed in its current state');
            }

            $fromStatus = (string) $action->status;
            $action->update([
                'status' => 'executed',
                'executed_at' => now(),
                'error_json' => null,
                'execution_json' => [
                    'status' => 'success',
                    'executed_by' => $user?->id,
                    'executed_at' => now()->toISOString(),
                    'idempotency_key' => $resolvedKey,
                ],
            ]);

            $this->audit($user, 'agent.action.executed', $action, $this->buildActionAuditProperties($action, [
                'from_status' => $fromStatus,
                'to_status' => 'executed',
                'executed_at' => optional($action->executed_at)->toISOString(),
                'idempotency_key' => $resolvedKey,
                'execution_result' => (array) ($action->execution_json ?? []),
            ]));

            return ApiService::response([
                'message' => 'Action executed successfully',
                'data' => [
                    'idempotent_replay' => false,
                    'action' => $action->fresh('approvals'),
                ],
            ]);
        } finally {
            optional($lock)->release();
        }
    }

    private function canTransition(string $fromStatus, string $toStatus): bool
    {
        $allowed = [
            'proposed' => ['approved', 'rejected'],
            'approved' => ['executed'],
        ];

        return in_array($toStatus, $allowed[$fromStatus] ?? [], true);
    }

    private function transitionError(string $message): JsonResponse
    {
        return ApiService::response([
            'message' => $message,
            'errors' => [
                ['path' => 'status', 'code' => 'INVALID_TRANSITION', 'message' => $message],
            ],
        ], 422);
    }

    private function buildActionAuditProperties(AgentAction $action, array $extra = []): array
    {
        $base = [
            'agent_id' => (string) $action->agent_id,
            'run_id' => (string) ($action->run_id ?? ''),
            'action_id' => (string) $action->id,
            'action_type' => (string) $action->action_type,
            'requires_approval' => (bool) $action->requires_approval,
            'idempotency_key' => (string) ($action->idempotency_key ?? ''),
            'payload_hash' => $this->payloadHash((array) ($action->payload_json ?? [])),
        ];

        return array_merge($base, $extra);
    }

    private function payloadHash(array $payload): string
    {
        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function audit($user, string $action, $subject, array $properties = []): void
    {
        $requestId = (string) request()->attributes->get('request_id', '');
        if ($requestId !== '' && ! array_key_exists('request_id', $properties)) {
            $properties['request_id'] = $requestId;
        }

        AuditLog::create([
            'account_id' => $user?->account_id,
            'team_id' => $user?->team_id,
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->id,
            'properties' => $properties,
        ]);
    }
}
