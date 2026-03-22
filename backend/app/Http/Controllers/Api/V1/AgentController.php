<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentAction;
use App\Models\AgentConfigVersion;
use App\Models\AgentRun;
use App\Models\AuditLog;
use App\Services\Api\ApiService;
use App\Services\AgentActionScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * @OA\Tag(name="Agents", description="AI agents")
 */
class AgentController extends Controller
{
    private const EXTERNAL_ACTION_TYPES = [
        'send_email',
        'webhook',
        'move_stage',
        'update_field',
    ];

    public function __construct()
    {
        $this->authorizeResource(Agent::class, 'agent');
    }

    /**
     * @OA\Get(
     *   path="/api/v1/agents",
     *   tags={"Agents"},
     *   summary="List agents",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="q", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="is_active", in="query", @OA\Schema(type="boolean")),
     *   @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Agents retrieved",
     *     @OA\JsonContent(example={
     *       "message":"Agents retrieved successfully",
     *       "data":{
     *         "data":{{"id":"01hx...","name":"Sales Assistant","is_active":true}},
     *         "meta":{"current_page":1,"per_page":20,"total":1,"last_page":1}
     *       }
     *     })
     *   )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Agent::query()->where('account_id', $user->account_id);

        if ($request->filled('q')) {
            $q = (string) $request->query('q');
            $query->where(function ($inner) use ($q): void {
                $inner->where('name', 'like', '%'.$q.'%')
                    ->orWhere('role', 'like', '%'.$q.'%');
            });
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', (bool) $request->query('is_active'));
        } elseif ($request->filled('status')) {
            $status = (string) $request->query('status');
            if (in_array($status, ['active', 'inactive'], true)) {
                $query->where('is_active', $status === 'active');
            }
        }

        $sort = (string) $request->query('sort', '-created_at');
        $desc = str_starts_with($sort, '-');
        $field = ltrim($sort, '-');
        if (! in_array($field, ['created_at', 'updated_at', 'name', 'is_active'], true)) {
            $field = 'created_at';
        }
        $query->orderBy($field, $desc ? 'desc' : 'asc');

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $items = $query->paginate($perPage);

        return ApiService::response([
            'message' => 'Agents retrieved successfully',
            'data' => [
                'data' => $items->items(),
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
     * @OA\Get(
     *   path="/api/v1/agents/{id}",
     *   tags={"Agents"},
     *   summary="Get an agent",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Agent retrieved",
     *     @OA\JsonContent(example={
     *       "message":"Agent retrieved successfully",
     *       "data":{"id":"01hx...","name":"Sales Assistant","is_active":true,"current_config_version_id":"01hv..."}
     *     })
     *   )
     * )
     */
    public function show(Agent $agent): JsonResponse
    {
        return ApiService::response([
            'message' => 'Agent retrieved successfully',
            'data' => $agent,
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/agents",
     *   tags={"Agents"},
     *   summary="Create an agent",
     *   security={{"BearerAuth":{}}},
     *   @OA\RequestBody(required=true, @OA\JsonContent(
     *     example={
     *       "name":"Sales Assistant",
     *       "role":"assistant",
     *       "model_provider":"openai",
     *       "model_name":"gpt-4o-mini",
     *       "is_active":false,
     *       "scope_json":{"entities":{"deals":true}},
     *       "config_json":{"actions":{{"action_type":"send_email","payload_json":{"subject":"Hi"}}}}
     *     }
     *   )),
     *   @OA\Response(response=201, description="Agent created",
     *     @OA\JsonContent(example={
     *       "message":"Agent created successfully",
     *       "data":{"id":"01hx...","name":"Sales Assistant","is_active":false}
     *     })
     *   )
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string'],
            'role' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'scope_json' => ['nullable', 'array'],
            'model_provider' => ['nullable', 'string'],
            'model_name' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'config_json' => ['nullable', 'array'],
        ]);
        if (! array_key_exists('is_active', $data) && array_key_exists('status', $data)) {
            $data['is_active'] = $data['status'] === 'active';
        }

        $agent = Agent::query()->create([
            'account_id' => $user->account_id,
            'name' => $data['name'],
            'role' => $data['role'] ?? null,
            'scope_json' => $data['scope_json'] ?? null,
            'model_provider' => $data['model_provider'] ?? null,
            'model_name' => $data['model_name'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        $configVersion = AgentConfigVersion::query()->create([
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'version' => 1,
            'config_json' => $data['config_json'] ?? null,
            'created_by' => $user->id,
        ]);
        $agent->update(['current_config_version_id' => $configVersion->id]);

        $this->audit($user, 'agent.created', $agent, [
            'config_version_id' => $configVersion->id,
        ]);

        return ApiService::response([
            'message' => 'Agent created successfully',
            'data' => $agent,
        ], 201);
    }

    /**
     * @OA\Patch(
     *   path="/api/v1/agents/{id}",
     *   tags={"Agents"},
     *   summary="Update an agent",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\RequestBody(@OA\JsonContent(
     *     example={"name":"Sales Assistant v2","is_active":true,"config_json":{"actions":{}}}
     *   )),
     *   @OA\Response(response=200, description="Agent updated",
     *     @OA\JsonContent(example={
     *       "message":"Agent updated successfully",
     *       "data":{"id":"01hx...","name":"Sales Assistant v2","is_active":true}
     *     })
     *   )
     * )
     */
    public function update(Request $request, Agent $agent): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string'],
            'role' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'scope_json' => ['nullable', 'array'],
            'model_provider' => ['nullable', 'string'],
            'model_name' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'config_json' => ['nullable', 'array'],
        ]);
        if (! array_key_exists('is_active', $data) && array_key_exists('status', $data)) {
            $data['is_active'] = $data['status'] === 'active';
        }

        $user = $request->user();
        $agent->update(array_merge(
            Arr::except($data, ['config_json', 'status']),
            ['updated_by' => $user->id]
        ));

        if (array_key_exists('config_json', $data)) {
            $nextVersion = (int) (AgentConfigVersion::query()
                ->where('agent_id', $agent->id)
                ->max('version') ?? 0) + 1;
            $configVersion = AgentConfigVersion::query()->create([
                'agent_id' => $agent->id,
                'account_id' => $agent->account_id,
                'version' => $nextVersion,
                'config_json' => $data['config_json'],
                'created_by' => $user->id,
            ]);
            $agent->update(['current_config_version_id' => $configVersion->id]);
        }

        $this->audit($user, 'agent.updated', $agent, [
            'config_version_id' => $agent->current_config_version_id,
        ]);

        return ApiService::response([
            'message' => 'Agent updated successfully',
            'data' => $agent,
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/agents/{id}/activate",
     *   tags={"Agents"},
     *   summary="Activate an agent",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Agent activated",
     *     @OA\JsonContent(example={
     *       "message":"Agent activated successfully",
     *       "data":{"id":"01hx...","is_active":true}
     *     })
     *   )
     * )
     */
    public function activate(Request $request, Agent $agent): JsonResponse
    {
        $this->authorize('update', $agent);
        $agent->update([
            'is_active' => true,
            'updated_by' => $request->user()->id,
        ]);
        $this->audit($request->user(), 'agent.activated', $agent);

        return ApiService::response([
            'message' => 'Agent activated successfully',
            'data' => $agent,
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/agents/{id}/deactivate",
     *   tags={"Agents"},
     *   summary="Deactivate an agent",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Agent deactivated",
     *     @OA\JsonContent(example={
     *       "message":"Agent deactivated successfully",
     *       "data":{"id":"01hx...","is_active":false}
     *     })
     *   )
     * )
     */
    public function deactivate(Request $request, Agent $agent): JsonResponse
    {
        $this->authorize('update', $agent);
        $agent->update([
            'is_active' => false,
            'updated_by' => $request->user()->id,
        ]);
        $this->audit($request->user(), 'agent.deactivated', $agent);

        return ApiService::response([
            'message' => 'Agent deactivated successfully',
            'data' => $agent,
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/agents/{id}/test-run",
     *   tags={"Agents"},
     *   summary="Create a test run for an agent",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\RequestBody(@OA\JsonContent(example={"trigger_type":"manual","idempotency_key":"run-123"})),
     *   @OA\Response(response=200, description="Agent test run created",
     *     @OA\JsonContent(example={
     *       "message":"Agent run created successfully",
     *       "data":{"id":"01hx...","status":"success","trigger_type":"manual"}
     *     })
     *   )
     * )
     */
    public function testRun(Request $request, Agent $agent): JsonResponse
    {
        $this->authorize('update', $agent);
        $data = $request->validate([
            'trigger_type' => ['nullable', 'string', 'in:event,time,manual'],
            'idempotency_key' => ['nullable', 'string', 'max:191'],
        ]);

        if (! empty($data['idempotency_key'])) {
            $existing = AgentRun::query()
                ->where('agent_id', $agent->id)
                ->where('account_id', $agent->account_id)
                ->where('idempotency_key', $data['idempotency_key'])
                ->first();
            if ($existing) {
                return ApiService::response([
                    'message' => 'Agent run retrieved successfully',
                    'data' => $existing,
                ]);
            }
        }

        $run = AgentRun::query()->create([
            'agent_id' => $agent->id,
            'account_id' => $agent->account_id,
            'status' => 'running',
            'trigger_type' => $data['trigger_type'] ?? 'manual',
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'started_at' => now(),
            'created_by' => $request->user()->id,
        ]);

        $this->audit($request->user(), 'agent.run.created', $run, [
            'trigger_type' => $run->trigger_type,
        ]);
        $this->audit($request->user(), 'agent.run.started', $run, [
            'started_at' => optional($run->started_at)->toISOString(),
        ]);

        $actions = $this->proposeActions($agent, $run, $request->user());

        $run->update([
            'status' => 'success',
            'ended_at' => now(),
        ]);

        $this->audit($request->user(), 'agent.run.succeeded', $run, [
            'actions' => count($actions),
        ]);

        return ApiService::response([
            'message' => 'Agent run created successfully',
            'data' => $run->fresh(['actions']),
        ]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/agents/{id}/runs",
     *   tags={"Agents"},
     *   summary="List agent runs",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Agent runs retrieved",
     *     @OA\JsonContent(example={
     *       "message":"Agent runs retrieved successfully",
     *       "data":{"data":{{"id":"01hx...","status":"success"}}, "meta":{"current_page":1,"per_page":20,"total":1,"last_page":1}}
     *     })
     *   )
     * )
     */
    public function runs(Request $request, Agent $agent): JsonResponse
    {
        $this->authorize('view', $agent);
        $query = AgentRun::query()
            ->where('agent_id', $agent->id)
            ->where('account_id', $agent->account_id);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $items = $query->orderByDesc('created_at')->paginate($perPage);

        return ApiService::response([
            'message' => 'Agent runs retrieved successfully',
            'data' => [
                'data' => $items->items(),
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
     * @OA\Get(
     *   path="/api/v1/agents/{id}/runs/{runId}",
     *   tags={"Agents"},
     *   summary="Get agent run details",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="runId", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Agent run retrieved",
     *     @OA\JsonContent(example={
     *       "message":"Agent run retrieved successfully",
     *       "data":{"id":"01hx...","status":"success","actions":{{"id":"01hy...","status":"proposed"}}}
     *     })
     *   )
     * )
     */
    public function runDetail(Request $request, Agent $agent, string $runId): JsonResponse
    {
        $this->authorize('view', $agent);
        $scoring = app(AgentActionScoringService::class);
        $run = AgentRun::query()
            ->where('agent_id', $agent->id)
            ->where('account_id', $agent->account_id)
            ->where('id', $runId)
            ->firstOrFail();

        $run->load(['actions.approvals']);
        $runData = $run->toArray();
        $runData['actions'] = collect($run->actions ?? [])
            ->map(function (AgentAction $action) use ($scoring): array {
                return array_merge($action->toArray(), [
                    'score_json' => $scoring->scoreAction($action),
                ]);
            })
            ->values()
            ->all();
        $runData['score_json'] = $scoring->scoreRun($run);

        return ApiService::response([
            'message' => 'Agent run retrieved successfully',
            'data' => $runData,
        ]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/agents/{id}/logs",
     *   tags={"Agents"},
     *   summary="List agent actions (logs)",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Agent logs retrieved",
     *     @OA\JsonContent(example={
     *       "message":"Agent logs retrieved successfully",
     *       "data":{"data":{{"id":"01hy...","status":"proposed","action_type":"send_email"}}, "meta":{"current_page":1,"per_page":20,"total":1,"last_page":1}}
     *     })
     *   )
     * )
     */
    public function logs(Request $request, Agent $agent): JsonResponse
    {
        $this->authorize('view', $agent);
        $scoring = app(AgentActionScoringService::class);
        $query = AgentAction::query()
            ->where('agent_id', $agent->id)
            ->where('account_id', $agent->account_id)
            ->with('approvals');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('action_type')) {
            $query->where('action_type', (string) $request->query('action_type'));
        }
        if ($request->filled('run_id')) {
            $query->where('run_id', (string) $request->query('run_id'));
        }

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $items = $query->orderByDesc('created_at')->paginate($perPage);
        $rows = collect($items->items())
            ->map(function (AgentAction $action) use ($scoring): array {
                return array_merge($action->toArray(), [
                    'score_json' => $scoring->scoreAction($action),
                ]);
            })
            ->values()
            ->all();

        return ApiService::response([
            'message' => 'Agent logs retrieved successfully',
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

    public function destroy(Request $request, Agent $agent): Response
    {
        $this->authorize('delete', $agent);
        $agent->delete();
        $this->audit($request->user(), 'agent.deleted', $agent);
        return response()->noContent();
    }

    /**
     * @OA\Get(
     *   path="/api/v1/agents/{id}/config-versions",
     *   tags={"Agents"},
     *   summary="List agent config versions",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Config versions retrieved",
     *     @OA\JsonContent(example={
     *       "message":"Config versions retrieved successfully",
     *       "data":{{"id":"01hv...","version":1}}
     *     })
     *   )
     * )
     */
    public function configVersions(Request $request, Agent $agent): JsonResponse
    {
        $this->authorize('view', $agent);
        $versions = AgentConfigVersion::query()
            ->where('agent_id', $agent->id)
            ->where('account_id', $agent->account_id)
            ->orderByDesc('version')
            ->get();

        return ApiService::response([
            'message' => 'Config versions retrieved successfully',
            'data' => $versions,
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/agents/{id}/config-versions/{versionId}/restore",
     *   tags={"Agents"},
     *   summary="Restore an agent config version",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="versionId", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Config version restored",
     *     @OA\JsonContent(example={
     *       "message":"Config version restored successfully",
     *       "data":{"id":"01hx...","current_config_version_id":"01hv..."}
     *     })
     *   )
     * )
     */
    public function restoreConfigVersion(Request $request, Agent $agent, string $versionId): JsonResponse
    {
        $this->authorize('update', $agent);
        $version = AgentConfigVersion::query()
            ->where('agent_id', $agent->id)
            ->where('account_id', $agent->account_id)
            ->where('id', $versionId)
            ->firstOrFail();

        $agent->update([
            'current_config_version_id' => $version->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->audit($request->user(), 'agent.config.restored', $agent, [
            'config_version_id' => $version->id,
            'version' => $version->version,
        ]);

        return ApiService::response([
            'message' => 'Config version restored successfully',
            'data' => $agent->fresh(),
        ]);
    }

    private function proposeActions(Agent $agent, AgentRun $run, $user): array
    {
        $config = $agent->currentConfigVersion?->config_json ?? null;
        $actions = [];

        $rawActions = is_array($config) ? ($config['actions'] ?? []) : [];
        if (! is_array($rawActions) || count($rawActions) === 0) {
            $rawActions = [
                [
                    'action_type' => 'send_email',
                    'payload_json' => [
                        'subject' => 'Sample email',
                        'body' => 'This is a sandboxed agent test run.',
                    ],
                    'requires_approval' => true,
                ],
            ];
        }

        $rawActions = array_slice($rawActions, 0, 3);

        foreach ($rawActions as $index => $action) {
            if (! is_array($action)) {
                continue;
            }
            $actionType = (string) ($action['action_type'] ?? 'send_email');
            $payload = is_array($action['payload_json'] ?? null) ? $action['payload_json'] : [];
            $idempotencyKey = null;

            if (in_array($actionType, self::EXTERNAL_ACTION_TYPES, true)) {
                $idempotencyKey = (string) ($action['idempotency_key'] ?? $payload['idempotency_key'] ?? '');
                if ($idempotencyKey === '') {
                    $idempotencyKey = sprintf('%s:%s:%s', $agent->id, $run->id, $index);
                }
                $exists = AgentAction::query()
                    ->where('agent_id', $agent->id)
                    ->where('account_id', $agent->account_id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->exists();
                if ($exists) {
                    continue;
                }
            }

            $created = AgentAction::query()->create([
                'run_id' => $run->id,
                'agent_id' => $agent->id,
                'account_id' => $agent->account_id,
                'status' => ($action['requires_approval'] ?? true) ? 'proposed' : 'approved',
                'action_type' => $actionType,
                'payload_json' => $payload,
                'entity_type' => $action['entity_type'] ?? null,
                'entity_id' => $action['entity_id'] ?? null,
                'requires_approval' => (bool) ($action['requires_approval'] ?? true),
                'idempotency_key' => $idempotencyKey,
            ]);

            $actions[] = $created;

            $this->audit($user, 'agent.action.proposed', $created, [
                'agent_id' => (string) $agent->id,
                'run_id' => (string) $run->id,
                'action_id' => (string) $created->id,
                'action_type' => $actionType,
                'requires_approval' => (bool) $created->requires_approval,
                'idempotency_key' => (string) ($created->idempotency_key ?? ''),
                'payload_hash' => $this->payloadHash((array) ($created->payload_json ?? [])),
            ]);
        }

        return $actions;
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

    private function payloadHash(array $payload): string
    {
        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
