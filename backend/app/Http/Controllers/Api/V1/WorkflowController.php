<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Workflow;
use App\Models\WorkflowLog;
use App\Models\WorkflowRun;
use App\Models\WorkflowRunItem;
use App\Models\WorkflowTemplate;
use App\Services\Api\ApiService;
use App\Services\Features\FeatureService;
use App\Services\WorkflowRunService;
use App\Services\WorkflowValidationService;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

/**
 * @OA\Tag(name="Workflows", description="Workflows (automations)")
 */
class WorkflowController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Workflow::class, 'workflow');
    }

    /**
     * @OA\Get(
     *   path="/api/v1/workflows",
     *   tags={"Workflows"},
     *   summary="List workflows",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Workflows retrieved")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Workflow::query()->where('account_id', $user->account_id);

        if ($request->filled('q')) {
            $q = (string) $request->query('q');
            $query->where(function ($inner) use ($q): void {
                $inner->where('name', 'like', '%'.$q.'%')
                    ->orWhere('type', 'like', '%'.$q.'%');
            });
        }

        if ($request->filled('active')) {
            $active = (string) $request->query('active');
            if (in_array($active, ['1', 'true', 'active'], true)) {
                $query->where('active', true);
            } elseif (in_array($active, ['0', 'false', 'inactive'], true)) {
                $query->where('active', false);
            }
        }
        if ($request->filled('status')) {
            $status = (string) $request->query('status');
            if (in_array($status, ['draft', 'active', 'disabled'], true)) {
                $query->where('status', $status);
            }
        }

        $type = (string) ($request->query('type') ?? $request->query('trigger_type') ?? '');
        if ($type !== '') {
            $query->where('type', $type);
        }

        $sort = (string) $request->query('sort', '-created_at');
        $desc = str_starts_with($sort, '-');
        $field = ltrim($sort, '-');
        $allowed = ['created_at', 'updated_at', 'name', 'type'];
        if (! in_array($field, $allowed, true)) {
            $field = 'created_at';
        }
        $query->orderBy($field, $desc ? 'desc' : 'asc');

        $items = $query->paginate((int) $request->query('per_page', 20));

        return ApiService::response([
            'message' => 'Workflows retrieved successfully',
            'data' => [
                'data' => $items->items(),
                'meta' => ['current_page' => $items->currentPage(), 'per_page' => $items->perPage(), 'total' => $items->total(), 'last_page' => $items->lastPage()],
            ],
        ]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/workflows/{id}",
     *   tags={"Workflows"},
     *   summary="Get a workflow",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Workflow retrieved")
     * )
     */
    public function show(Workflow $workflow): JsonResponse
    {
        return ApiService::response(['message' => 'Workflow retrieved', 'data' => $workflow]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows",
     *   tags={"Workflows"},
     *   summary="Create a workflow",
     *   security={{"BearerAuth":{}}},
     *   @OA\RequestBody(required=true, @OA\JsonContent(type="object",
     *     @OA\Property(property="name", type="string"),
     *     @OA\Property(property="type", type="string"),
     *     @OA\Property(property="active", type="boolean"),
     *     @OA\Property(property="team_id", type="string"),
     *     @OA\Property(property="definition_json", type="object")
     *   )),
     *   @OA\Response(response=201, description="Workflow created")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string'],
            'type' => ['required', 'string'],
            'active' => ['sometimes', 'boolean'],
            'status' => ['nullable', 'string', 'in:draft,active,disabled'],
            'team_id' => ['nullable', 'ulid'],
            'definition_json' => ['nullable', 'array'],
        ]);
        if (! array_key_exists('status', $data)) {
            if (array_key_exists('active', $data)) {
                $data['status'] = $data['active'] ? 'active' : 'draft';
            } else {
                $data['status'] = 'active';
            }
        }
        if (! array_key_exists('active', $data)) {
            $data['active'] = $data['status'] === 'active';
        }

        $validator = app(WorkflowValidationService::class);
        $errors = $validator->validateDefinition(
            $data['definition_json'] ?? null,
            $data['type'] ?? null,
            $user
        );
        if (! empty($errors)) {
            return ApiService::response([
                'message' => 'Validation failed',
                'errors' => $errors,
            ], 422);
        }

        $wf = Workflow::query()->create(array_merge($data, [
            'account_id' => $user->account_id,
            'version' => 1,
        ]));

        return ApiService::response(['message' => 'Workflow created', 'data' => $wf], 201);
    }

    /**
     * @OA\Patch(
     *   path="/api/v1/workflows/{id}",
     *   tags={"Workflows"},
     *   summary="Update a workflow",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\RequestBody(@OA\JsonContent(type="object",
     *     @OA\Property(property="name", type="string"),
     *     @OA\Property(property="type", type="string"),
     *     @OA\Property(property="active", type="boolean"),
     *     @OA\Property(property="team_id", type="string"),
     *     @OA\Property(property="definition_json", type="object")
     *   )),
     *   @OA\Response(response=200, description="Workflow updated")
     * )
     */
    public function update(Request $request, Workflow $workflow): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string'],
            'type' => ['sometimes', 'string'],
            'active' => ['sometimes', 'boolean'],
            'status' => ['nullable', 'string', 'in:draft,active,disabled'],
            'team_id' => ['nullable', 'ulid'],
            'definition_json' => ['nullable', 'array'],
        ]);
        if (array_key_exists('status', $data) && ! array_key_exists('active', $data)) {
            $data['active'] = $data['status'] === 'active';
        }
        if (array_key_exists('active', $data) && ! array_key_exists('status', $data)) {
            $data['status'] = $data['active'] ? 'active' : 'disabled';
        }

        if (array_key_exists('definition_json', $data)) {
            $validator = app(WorkflowValidationService::class);
            $errors = $validator->validateDefinition(
                $data['definition_json'],
                $data['type'] ?? $workflow->type,
                $request->user()
            );
            if (! empty($errors)) {
                return ApiService::response([
                    'message' => 'Validation failed',
                    'errors' => $errors,
                ], 422);
            }
        }
        $workflow->update($data);
        return ApiService::response(['message' => 'Workflow updated', 'data' => $workflow]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows/{id}/publish",
     *   tags={"Workflows"},
     *   summary="Publish a workflow (draft -> active, version++)",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Workflow published")
     * )
     */
    public function publish(Workflow $workflow): JsonResponse
    {
        $this->authorize('update', $workflow);

        if ($workflow->status !== 'active') {
            $workflow->status = 'active';
            $workflow->active = true;
            $workflow->version = max(1, (int) $workflow->version) + 1;
            $workflow->save();
        }

        return ApiService::response(['message' => 'Workflow published', 'data' => $workflow]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows/{id}/enable",
     *   tags={"Workflows"},
     *   summary="Enable a workflow",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Workflow enabled")
     * )
     */
    public function enable(Workflow $workflow): JsonResponse
    {
        $this->authorize('update', $workflow);
        $workflow->update(['status' => 'active', 'active' => true]);

        return ApiService::response(['message' => 'Workflow enabled', 'data' => $workflow->refresh()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows/{id}/disable",
     *   tags={"Workflows"},
     *   summary="Disable a workflow",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Workflow disabled")
     * )
     */
    public function disable(Workflow $workflow): JsonResponse
    {
        $this->authorize('update', $workflow);
        $workflow->update(['status' => 'disabled', 'active' => false]);

        return ApiService::response(['message' => 'Workflow disabled', 'data' => $workflow->refresh()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows/{id}/duplicate",
     *   tags={"Workflows"},
     *   summary="Duplicate a workflow as draft",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=201, description="Workflow duplicated")
     * )
     */
    public function duplicate(Workflow $workflow): JsonResponse
    {
        $this->authorize('update', $workflow);

        $copy = $workflow->replicate(['last_ran_at']);
        $copy->name = $workflow->name.' (Copy)';
        $copy->status = 'draft';
        $copy->version = 1;
        $copy->active = false;
        $copy->last_ran_at = null;
        $copy->save();

        return ApiService::response(['message' => 'Workflow duplicated', 'data' => $copy], 201);
    }

    /**
     * @OA\Delete(
     *   path="/api/v1/workflows/{id}",
     *   tags={"Workflows"},
     *   summary="Delete a workflow",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=204, description="No Content")
     * )
     */
    public function destroy(Workflow $workflow): \Illuminate\Http\Response
    {
        $workflow->delete();
        return response()->noContent();
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows/{id}/run-test",
     *   tags={"Automations"},
     *   summary="Execute workflow in simulate mode",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Workflow test executed")
     * )
     */
    public function runTest(Request $request, Workflow $workflow): JsonResponse
    {
        $requestId = (string) $request->attributes->get('request_id', '');
        $rateLimit = (array) config('workflows.rate_limit', []);
        $maxAttempts = max(1, (int) ($rateLimit['max_attempts'] ?? 30));
        $decaySeconds = max(1, (int) ($rateLimit['decay_seconds'] ?? 60));
        $rateKey = 'workflow:run:' . $workflow->id;
        if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($rateKey);
            return ApiService::response([
                'message' => 'Workflow run rate limit exceeded.',
                'errors' => [
                    ['path' => 'run', 'code' => 'RATE_LIMITED', 'message' => 'Too many workflow runs. Try again later.'],
                ],
                'retry_after' => $retryAfter,
            ], 429);
        }
        RateLimiter::hit($rateKey, $decaySeconds);

        $validator = app(WorkflowValidationService::class);
        $errors = $validator->validateDefinition(
            $workflow->definition_json,
            $workflow->type,
            $request->user()
        );
        if (! empty($errors)) {
            Log::info('workflow.validate', ['workflow_id' => $workflow->id, 'errors' => $errors]);
            return ApiService::response([
                'message' => 'Validation failed',
                'errors' => $errors,
            ], 422);
        }

        $mode = $request->input('mode', 'simulate');
        $limit = (int) $request->input('limit', 50);
        $maxDurationMs = (int) $request->input('max_duration_ms', 5000);

        if ($mode === 'execute') {
            $this->authorize('runExecute', $workflow);
        } else {
            $this->authorize('runSimulate', $workflow);
            $mode = 'simulate';
        }

        $lockKey = null;
        if ($mode === 'execute') {
            $lockKey = 'workflow:execute_lock:' . $workflow->id;
            if (! Cache::add($lockKey, now()->toIsoString(), $decaySeconds)) {
                return ApiService::response([
                    'message' => 'Workflow execution already in progress.',
                    'errors' => [
                        ['path' => 'run', 'code' => 'LOOP_GUARD', 'message' => 'Workflow execution is locked to prevent loops.'],
                    ],
                ], 409);
            }
        }

        $runService = app(WorkflowRunService::class);
        Log::info('workflow.run.started', [
            'workflow_id' => $workflow->id,
            'mode' => $mode,
            'limit' => $limit,
            'request_id' => $requestId,
        ]);

        $result = [];
        try {
            $result = $runService->runTest($workflow, [
                'mode' => $mode,
                'limit' => $limit,
                'max_duration_ms' => $maxDurationMs,
                'triggered_by_type' => 'user',
                'triggered_by_id' => (string) ($request->user()?->id ?? ''),
            ]);
            Log::info('workflow.run.completed', [
                'workflow_id' => $workflow->id,
                'mode' => $mode,
                'run_id' => $result['run_id'] ?? null,
                'metrics' => $result['metrics'] ?? null,
                'request_id' => $requestId,
            ]);
        } catch (\Throwable $e) {
            Log::error('workflow.run.failed', [
                'workflow_id' => $workflow->id,
                'mode' => $mode,
                'run_id' => $result['run_id'] ?? null,
                'exception' => $e::class,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'request_id' => $requestId,
            ]);
            return ApiService::response([
                'message' => 'Workflow run failed',
                'errors' => [
                    [
                        'path' => 'run',
                        'code' => 'RUN_FAILED',
                        'message' => app()->isProduction()
                            ? 'Workflow run failed. Check server logs with this workflow id.'
                            : $e->getMessage(),
                    ],
                ],
            ], 422);
        } finally {
            if ($lockKey) {
                Cache::forget($lockKey);
            }
        }

        $legacy = [
            'candidates' => $result['metrics']['candidates'] ?? null,
            // Backward compatibility for legacy clients/tests expecting "logs"
            'logs' => is_array($result['items'] ?? null) ? $result['items'] : [],
        ];

        return ApiService::response([
            'message' => 'Workflow test executed',
            'data' => array_merge($result, $legacy),
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows/validate",
     *   tags={"Workflows"},
     *   summary="Validate workflow definition",
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=200, description="Workflow definition valid"),
     *   @OA\Response(response=422, description="Validation failed")
     * )
     */
    public function validateDefinition(Request $request, WorkflowValidationService $validator): JsonResponse
    {
        $payload = $request->validate([
            'type' => ['nullable', 'string'],
            'definition_json' => ['nullable', 'array'],
            'trigger' => ['nullable', 'array'],
            'conditions' => ['nullable', 'array'],
            'actions' => ['nullable', 'array'],
        ]);

        $definition = $payload['definition_json']
            ?? [
                'trigger' => $payload['trigger'] ?? null,
                'conditions' => $payload['conditions'] ?? null,
                'actions' => $payload['actions'] ?? null,
            ];

        $errors = $validator->validateDefinition($definition, $payload['type'] ?? null, $request->user());
        if (! empty($errors)) {
            Log::info('workflow.validate', ['errors' => $errors]);
            return ApiService::response([
                'message' => 'Validation failed',
                'errors' => $errors,
            ], 422);
        }

        Log::info('workflow.validate', ['valid' => true]);
        return ApiService::response([
            'message' => 'Workflow definition valid',
            'data' => ['valid' => true],
        ]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/workflows/{id}/logs",
     *   tags={"Workflows"},
     *   summary="List workflow logs",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=20)),
     *   @OA\Response(response=200, description="Logs retrieved")
     * )
     */
    public function logs(Request $request, Workflow $workflow): JsonResponse
    {
        $this->authorize('logs', $workflow);

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $items = WorkflowLog::query()
            ->where('workflow_id', $workflow->id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return ApiService::response([
            'message' => 'Workflow logs retrieved',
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
     *   path="/api/v1/workflows/{id}/runs",
     *   tags={"Workflows"},
     *   summary="List workflow runs",
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=200, description="Runs retrieved")
     * )
     */
    public function runs(Request $request, Workflow $workflow): JsonResponse
    {
        $this->authorize('runsView', $workflow);

        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $query = WorkflowRun::query()->where('workflow_id', $workflow->id);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('mode')) {
            $query->where('mode', (string) $request->query('mode'));
        }
        if ($request->filled('q')) {
            $q = (string) $request->query('q');
            $query->where(function ($inner) use ($q): void {
                $inner->where('id', 'like', '%'.$q.'%')
                    ->orWhere('triggered_by_id', 'like', '%'.$q.'%');
            });
        }

        $items = $query->orderBy('created_at', 'desc')->paginate($perPage);
        $runs = array_map(
            fn ($run) => $run instanceof WorkflowRun ? $this->normalizeRunForApi($run) : (array) $run,
            $items->items()
        );

        return ApiService::response([
            'message' => 'Workflow runs retrieved',
            'data' => [
                'data' => $runs,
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
     *   path="/api/v1/workflows/{id}/runs/{runId}",
     *   tags={"Workflows"},
     *   summary="Get workflow run detail",
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=200, description="Run retrieved")
     * )
     */
    public function runDetail(Workflow $workflow, string $runId): JsonResponse
    {
        $this->authorize('runsView', $workflow);

        $run = WorkflowRun::query()
            ->where('workflow_id', $workflow->id)
            ->whereKey($runId)
            ->firstOrFail();

        $items = $run->items()->orderBy('created_at', 'asc')->get();

        return ApiService::response([
            'message' => 'Workflow run retrieved',
            'data' => [
                'run' => $this->normalizeRunForApi($run),
                'items' => $items,
            ],
        ]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/workflows/{id}/runs/export",
     *   tags={"Workflows"},
     *   summary="Export workflow runs",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="format", in="query", required=false, @OA\Schema(type="string", enum={"json","csv"})),
     *   @OA\Response(response=200, description="Export file")
     * )
     */
    public function exportRuns(Request $request, Workflow $workflow): Response
    {
        $this->authorize('runsView', $workflow);

        $format = strtolower((string) $request->query('format', 'json'));
        $limit = max(1, min((int) $request->query('limit', 500), 1000));

        $query = WorkflowRun::query()->where('workflow_id', $workflow->id);
        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('mode')) {
            $query->where('mode', (string) $request->query('mode'));
        }
        if ($request->filled('q')) {
            $q = (string) $request->query('q');
            $query->where(function ($inner) use ($q): void {
                $inner->where('id', 'like', '%'.$q.'%')
                    ->orWhere('triggered_by_id', 'like', '%'.$q.'%');
            });
        }

        $runs = $query->orderBy('created_at', 'desc')->limit($limit)->get();

        if ($format === 'csv') {
            $filename = 'workflow-runs-'.$workflow->id.'.csv';
            return response()->streamDownload(function () use ($runs): void {
                echo $this->csvRow([
                    'id','workflow_id','mode','status','error_code','error_message','candidates','matched','actions','errors','duration_ms','started_at','finished_at','triggered_by_type','triggered_by_id',
                ]);
                foreach ($runs as $run) {
                    $normalized = $this->normalizeRunForApi($run);
                    echo $this->csvRow([
                        $normalized['id'] ?? '',
                        $normalized['workflow_id'] ?? '',
                        $normalized['mode'] ?? '',
                        $normalized['status'] ?? '',
                        $normalized['error_code'] ?? '',
                        $normalized['error_message'] ?? '',
                        $normalized['candidates_count'] ?? 0,
                        $normalized['matched_count'] ?? 0,
                        $normalized['actions_count'] ?? 0,
                        $normalized['errors_count'] ?? 0,
                        $normalized['duration_ms'] ?? 0,
                        $normalized['started_at'] ?? null,
                        $normalized['finished_at'] ?? null,
                        $normalized['triggered_by_type'] ?? null,
                        $normalized['triggered_by_id'] ?? null,
                    ]);
                }
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $filename = 'workflow-runs-'.$workflow->id.'.json';
        return response()->streamDownload(function () use ($runs): void {
            $payload = $runs->map(fn (WorkflowRun $run) => $this->normalizeRunForApi($run))->values()->all();
            echo json_encode($payload, JSON_PRETTY_PRINT);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/workflows/{id}/runs/{runId}/export",
     *   tags={"Workflows"},
     *   summary="Export workflow run detail",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="format", in="query", required=false, @OA\Schema(type="string", enum={"json","csv"})),
     *   @OA\Response(response=200, description="Export file")
     * )
     */
    public function exportRunDetail(Request $request, Workflow $workflow, string $runId): Response
    {
        $this->authorize('runsView', $workflow);

        $format = strtolower((string) $request->query('format', 'json'));

        $run = WorkflowRun::query()
            ->where('workflow_id', $workflow->id)
            ->whereKey($runId)
            ->firstOrFail();
        $items = $run->items()->orderBy('created_at', 'asc')->get();

        if ($format === 'csv') {
            $filename = 'workflow-run-'.$run->id.'.csv';
            return response()->streamDownload(function () use ($run, $items): void {
                echo $this->csvRow([
                    'run_id','entity_type','entity_id','matched','action_type','action_status','action_reason',
                ]);
                foreach ($items as $item) {
                    $actions = (array) ($item->actions_json ?? []);
                    if (empty($actions)) {
                        echo $this->csvRow([
                            $run->id,
                            $item->entity_type,
                            $item->entity_id,
                            $item->matched ? '1' : '0',
                            '',
                            '',
                            '',
                        ]);
                        continue;
                    }
                    foreach ($actions as $action) {
                        $action = (array) $action;
                        echo $this->csvRow([
                            $run->id,
                            $item->entity_type,
                            $item->entity_id,
                            $item->matched ? '1' : '0',
                            $action['type'] ?? '',
                            $action['status'] ?? '',
                            $action['reason'] ?? '',
                        ]);
                    }
                }
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $filename = 'workflow-run-'.$run->id.'.json';
        return response()->streamDownload(function () use ($run, $items): void {
            echo json_encode(['run' => $this->normalizeRunForApi($run), 'items' => $items], JSON_PRETTY_PRINT);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows/{id}/runs/{runId}/retry",
     *   tags={"Workflows"},
     *   summary="Retry a failed workflow run item",
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=200, description="Retry executed")
     * )
     */
    public function retryRunItem(Request $request, Workflow $workflow, string $runId): JsonResponse
    {
        $this->authorize('runExecute', $workflow);

        $data = $request->validate([
            'item_id' => ['required', 'string'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        $run = WorkflowRun::query()
            ->where('workflow_id', $workflow->id)
            ->whereKey($runId)
            ->firstOrFail();

        $item = $run->items()->whereKey($data['item_id'])->firstOrFail();
        if ($item->entity_type !== 'invoice') {
            return ApiService::response([
                'message' => 'Retry not supported for this entity type.',
                'errors' => [
                    ['path' => 'item_id', 'code' => 'UNSUPPORTED_ENTITY', 'message' => 'Only invoice items are supported.'],
                ],
            ], 422);
        }

        $invoice = Invoice::query()->find($item->entity_id);
        if (! $invoice) {
            return ApiService::response([
                'message' => 'Invoice not found.',
                'errors' => [
                    ['path' => 'item_id', 'code' => 'NOT_FOUND', 'message' => 'Invoice not found.'],
                ],
            ], 404);
        }

        $idempotencyKey = trim((string) $data['idempotency_key']);
        $lockKey = sprintf(
            'workflow:retry:%s:%s:%s',
            (string) $workflow->id,
            (string) $item->id,
            sha1($idempotencyKey)
        );

        $lock = Cache::lock($lockKey, 20);
        if (! $lock->get()) {
            return ApiService::response([
                'message' => 'Retry already in progress for this idempotency key.',
                'errors' => [
                    ['path' => 'idempotency_key', 'code' => 'RETRY_IN_PROGRESS', 'message' => 'Retry already in progress.'],
                ],
            ], 409);
        }

        try {
            $existingRun = WorkflowRun::query()
                ->where('workflow_id', $workflow->id)
                ->whereJsonContains('summary_json->retry->idempotency_key', $idempotencyKey)
                ->whereJsonContains('summary_json->retry->source_item_id', (string) $item->id)
                ->latest('created_at')
                ->first();

            if ($existingRun) {
                $this->logWorkflowRetryAudit($request, $workflow, $existingRun, $item, true, $idempotencyKey);

                return ApiService::response([
                    'message' => 'Retry already executed (idempotent replay)',
                    'data' => array_merge(
                        $this->workflowRunToPayload($existingRun),
                        ['idempotent_replay' => true]
                    ),
                ]);
            }

            $runService = app(WorkflowRunService::class);
            $result = $runService->runSingleInvoice($workflow, $invoice, [
                'mode' => 'execute',
                'triggered_by_type' => 'user',
                'triggered_by_id' => (string) ($request->user()?->id ?? ''),
                'idempotency_key' => $idempotencyKey,
                'retry_of_run_id' => (string) $run->id,
                'retry_of_item_id' => (string) $item->id,
            ]);

            $this->logWorkflowRetryAudit($request, $workflow, $run, $item, false, $idempotencyKey, (string) ($result['run_id'] ?? ''));
        } finally {
            optional($lock)->release();
        }

        return ApiService::response([
            'message' => 'Retry executed',
            'data' => array_merge($result, ['idempotent_replay' => false]),
        ]);
    }

    private function workflowRunToPayload(WorkflowRun $run): array
    {
        $items = $run->items()->orderBy('created_at', 'asc')->get();
        $summary = (array) ($run->summary_json ?? []);
        $metrics = (array) ($summary['metrics'] ?? []);
        $errors = array_values(array_filter((array) ($summary['errors'] ?? []), fn ($error) => is_array($error)));

        if (! array_key_exists('duration_ms', $metrics)) {
            $metrics['duration_ms'] = (int) ($run->duration_ms ?? 0);
        }

        return [
            'run_id' => (string) $run->id,
            'workflow_id' => (string) $run->workflow_id,
            'mode' => (string) $run->mode,
            'status' => (string) $run->status,
            'metrics' => $metrics,
            'items' => $items->map(fn ($item) => [
                'entity_type' => (string) $item->entity_type,
                'entity_id' => (string) $item->entity_id,
                'matched' => (bool) $item->matched,
                'evaluation' => (array) ($item->evaluation_json ?? []),
                'actions' => array_values(array_filter((array) ($item->actions_json ?? []), fn ($action) => is_array($action))),
                'errors' => array_values(array_filter((array) ($item->error_json ?? []), fn ($error) => is_array($error))),
            ])->values()->all(),
            'errors' => $errors,
        ];
    }

    private function normalizeRunForApi(WorkflowRun $run): array
    {
        $summary = (array) ($run->summary_json ?? []);
        $firstError = null;
        foreach ((array) ($summary['errors'] ?? []) as $error) {
            if (is_array($error)) {
                $firstError = $error;
                break;
            }
        }

        $errorCode = null;
        if (! empty($summary['error_code']) && is_string($summary['error_code'])) {
            $errorCode = $summary['error_code'];
        } elseif (is_array($firstError) && ! empty($firstError['code']) && is_string($firstError['code'])) {
            $errorCode = $firstError['code'];
        }

        $errorMessage = null;
        if (! empty($summary['error_message']) && is_string($summary['error_message'])) {
            $errorMessage = $summary['error_message'];
        } elseif (is_array($firstError) && ! empty($firstError['message']) && is_string($firstError['message'])) {
            $errorMessage = $firstError['message'];
        }

        return array_merge($run->toArray(), [
            'started_at' => optional($run->started_at)->toIso8601String(),
            'finished_at' => optional($run->finished_at)->toIso8601String(),
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
        ]);
    }

    private function logWorkflowRetryAudit(
        Request $request,
        Workflow $workflow,
        ?WorkflowRun $run,
        WorkflowRunItem $item,
        bool $isReplay,
        string $idempotencyKey,
        ?string $newRunId = null
    ): void {
        try {
            /** @var \App\Models\User|null $actor */
            $actor = $request->user();
            if (! $actor) {
                return;
            }

            $payload = [
                'retry_of_item_id' => (string) ($item->id ?? ''),
                'idempotency_key' => $idempotencyKey,
                'request_id' => (string) $request->attributes->get('request_id', ''),
            ];
            if ($run) {
                $payload['run_id'] = (string) $run->id;
            }
            if (is_string($newRunId) && $newRunId !== '') {
                $payload['new_run_id'] = $newRunId;
            }

            $record = [
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'action' => $isReplay ? 'workflow_run_item_retry_replayed' : 'workflow_run_item_retry',
            ];

            if (Schema::hasColumn('audit_logs', 'user_id')) {
                $record['user_id'] = $actor->id;
            }
            if (Schema::hasColumn('audit_logs', 'actor_id')) {
                $record['actor_id'] = $actor->id;
            }
            if (Schema::hasColumn('audit_logs', 'module')) {
                $record['module'] = 'ops';
            }
            if (Schema::hasColumn('audit_logs', 'target_id')) {
                $record['target_id'] = (string) $workflow->id;
            }
            if (Schema::hasColumn('audit_logs', 'subject_type')) {
                $record['subject_type'] = Workflow::class;
            }
            if (Schema::hasColumn('audit_logs', 'subject_id')) {
                $record['subject_id'] = (string) $workflow->id;
            }
            if (Schema::hasColumn('audit_logs', 'ip')) {
                $record['ip'] = $request->ip();
            }
            if (Schema::hasColumn('audit_logs', 'ua')) {
                $record['ua'] = (string) $request->userAgent();
            }
            if (Schema::hasColumn('audit_logs', 'diff_json')) {
                $record['diff_json'] = $payload;
            }
            if (Schema::hasColumn('audit_logs', 'properties')) {
                $record['properties'] = $payload;
            }

            AuditLog::query()->create($record);
        } catch (\Throwable) {
        }
    }

    private function csvRow(array $values): string
    {
        $escaped = array_map(function ($value): string {
            $value = $value === null ? '' : (string) $value;
            if (str_contains($value, '"') || str_contains($value, ',') || str_contains($value, "\n")) {
                $value = '"'.str_replace('"', '""', $value).'"';
            }
            return $value;
        }, $values);

        return implode(',', $escaped)."\n";
    }

    /**
     * @OA\Get(
     *   path="/api/v1/workflows/templates",
     *   tags={"Workflows"},
     *   summary="List workflow templates",
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=200, description="Templates retrieved")
     * )
     */
    public function templates(): JsonResponse
    {
        $user = request()->user();
        $features = app(FeatureService::class);

        $system = array_values(array_map(function (array $template): array {
            return $this->formatTemplate($template, true);
        }, array_filter((array) config('workflows.templates', []), function (array $template) use ($features, $user): bool {
            return $this->templateAllowedForAccount($template, $features, $user->account);
        })));

        $accountTemplates = WorkflowTemplate::query()
            ->where('account_id', $user->account_id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->filter(fn (WorkflowTemplate $tpl): bool => $this->templateAllowedForAccount($tpl->toArray(), $features, $user->account))
            ->map(fn (WorkflowTemplate $tpl) => $this->formatTemplate($tpl->toArray(), (bool) $tpl->is_system))
            ->values()
            ->all();

        return ApiService::response([
            'message' => 'Workflow templates retrieved',
            'data' => array_values(array_merge($system, $accountTemplates)),
        ]);
    }

    /**
     * @param array<string, mixed> $template
     */
    private function templateAllowedForAccount(array $template, FeatureService $features, ?\App\Models\Account $account): bool
    {
        if (! $account) {
            return false;
        }

        $requiredFeatures = collect((array) ($template['required_features'] ?? []))
            ->map(fn ($value): string => trim((string) $value))
            ->filter(fn (string $value): bool => $value !== '')
            ->values();

        $requiredPacks = collect((array) ($template['required_packs'] ?? []))
            ->map(fn ($value): string => trim((string) $value))
            ->filter(fn (string $value): bool => $value !== '')
            ->values();

        foreach ((array) ($template['tags'] ?? []) as $tag) {
            $normalized = trim((string) $tag);
            if (str_starts_with($normalized, 'feature:')) {
                $requiredFeatures->push(substr($normalized, strlen('feature:')));
            } elseif (str_starts_with($normalized, 'pack:')) {
                $requiredPacks->push(substr($normalized, strlen('pack:')));
            }
        }

        foreach ($requiredFeatures->unique()->all() as $featureKey) {
            if (! $features->enabled($featureKey, $account)) {
                return false;
            }
        }

        foreach ($requiredPacks->unique()->all() as $packKey) {
            $mappedPackFeature = $this->normalizePackFeatureKey($packKey);
            if ($mappedPackFeature === null || ! $features->enabled($mappedPackFeature, $account)) {
                return false;
            }
        }

        return true;
    }

    private function normalizePackFeatureKey(string $packKey): ?string
    {
        $value = strtolower(trim($packKey));
        return match ($value) {
            'it', 'italy', 'pack_it' => 'pack_it',
            'fr', 'france', 'pack_fr' => 'pack_fr',
            default => null,
        };
    }

    /**
     * @OA\Post(
     *   path="/api/v1/workflows/{id}/save-template",
     *   tags={"Workflows"},
     *   summary="Save a workflow as template",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=201, description="Template created")
     * )
     */
    public function saveTemplate(Request $request, Workflow $workflow): JsonResponse
    {
        $this->authorize('update', $workflow);

        $data = $request->validate([
            'name' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'string'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string'],
        ]);

        $template = WorkflowTemplate::query()->create([
            'account_id' => $workflow->account_id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'category' => $data['category'] ?? null,
            'tags' => $data['tags'] ?? [],
            'type' => $workflow->type,
            'definition_json' => $workflow->definition_json ?? [],
            'created_by' => $request->user()?->id,
            'is_system' => false,
        ]);

        return ApiService::response([
            'message' => 'Workflow template created',
            'data' => $this->formatTemplate($template->toArray(), false),
        ], 201);
    }

    /**
     * @param array<string, mixed> $template
     */
    private function formatTemplate(array $template, bool $isSystem): array
    {
        $definition = (array) ($template['definition_json'] ?? []);
        return [
            'id' => (string) ($template['id'] ?? ''),
            'name' => (string) ($template['name'] ?? ''),
            'description' => $template['description'] ?? null,
            'category' => $template['category'] ?? null,
            'tags' => $template['tags'] ?? [],
            'type' => (string) ($template['type'] ?? ''),
            'definition_json' => $definition,
            'preview' => $this->buildTemplatePreview((string) ($template['type'] ?? ''), $definition),
            'is_system' => $isSystem,
        ];
    }

    /**
     * @param array<string, mixed> $definition
     */
    private function buildTemplatePreview(string $type, array $definition): string
    {
        if ($type === 'invoice_due_reminders') {
            $days = array_values(array_filter((array) ($definition['days'] ?? []), fn ($v) => is_numeric($v)));
            $actions = (array) ($definition['actions'] ?? []);
            $actionLabels = [];
            if (! empty($actions['email'])) {
                $actionLabels[] = 'email';
            }
            if (! empty($actions['activity'])) {
                $actionLabels[] = 'activity';
            }
            $daysLabel = ! empty($days) ? implode(', ', $days) : 'n/a';
            $actionsLabel = ! empty($actionLabels) ? implode(', ', $actionLabels) : 'n/a';
            return "Days: {$daysLabel} · Actions: {$actionsLabel}";
        }

        return 'Template for '.$type;
    }
}
