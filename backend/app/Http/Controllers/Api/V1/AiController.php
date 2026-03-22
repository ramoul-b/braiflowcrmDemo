<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AiRequest;
use App\Services\Ai\AiService;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="AI", description="AI summaries and drafting")
 */
class AiController extends Controller
{
    public function __construct(private readonly AiService $ai)
    {
    }

    /**
     * @OA\Post(
     *   path="/api/v1/ai/summaries",
     *   tags={"AI"},
     *   summary="Generate a summary",
     *   security={{"BearerAuth":{}}},
     *   @OA\RequestBody(required=true, @OA\JsonContent(
     *     example={"input":"Long text to summarize","context":{"tone":"concise"}}
     *   )),
     *   @OA\Response(response=200, description="Summary generated",
     *     @OA\JsonContent(example={
     *       "message":"Summary generated successfully",
     *       "data":{"summary":"AI summary placeholder.","tokens":0,"model":"gpt-4o-mini"}
     *     })
     *   )
     * )
     */
    public function summarize(Request $request): JsonResponse
    {
        $data = $request->validate([
            'input' => ['required', 'string'],
            'context' => ['nullable', 'array'],
        ]);

        $started = microtime(true);
        try {
            $result = $this->ai->summarize($data['input'], $data['context'] ?? []);
            $this->storeRequest($request, 'summary', $result, [
                'input_length' => strlen($data['input']),
            ], (int) ((microtime(true) - $started) * 1000));
        } catch (\Throwable $e) {
            $this->storeRequest($request, 'summary', null, [
                'input_length' => strlen($data['input']),
            ], (int) ((microtime(true) - $started) * 1000), 'failed', $e->getMessage());
            throw $e;
        }

        return ApiService::response([
            'message' => 'Summary generated successfully',
            'data' => $result,
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/ai/draft-email",
     *   tags={"AI"},
     *   summary="Draft an email",
     *   security={{"BearerAuth":{}}},
     *   @OA\RequestBody(required=true, @OA\JsonContent(
     *     example={"prompt":"Write a follow-up email","context":{"language":"fr"}}
     *   )),
     *   @OA\Response(response=200, description="Draft generated",
     *     @OA\JsonContent(example={
     *       "message":"Draft generated successfully",
     *       "data":{"subject":"AI draft subject","body":"AI draft body placeholder.","tokens":0,"model":"gpt-4o-mini"}
     *     })
     *   )
     * )
     */
    public function draftEmail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prompt' => ['required', 'string'],
            'context' => ['nullable', 'array'],
        ]);

        $started = microtime(true);
        try {
            $result = $this->ai->draftEmail($data['prompt'], $data['context'] ?? []);
            $this->storeRequest($request, 'draft_email', $result, [
                'prompt_length' => strlen($data['prompt']),
            ], (int) ((microtime(true) - $started) * 1000));
        } catch (\Throwable $e) {
            $this->storeRequest($request, 'draft_email', null, [
                'prompt_length' => strlen($data['prompt']),
            ], (int) ((microtime(true) - $started) * 1000), 'failed', $e->getMessage());
            throw $e;
        }

        return ApiService::response([
            'message' => 'Draft generated successfully',
            'data' => $result,
        ]);
    }

    private function audit($user, string $action, array $properties = []): void
    {
        AuditLog::create([
            'account_id' => $user?->account_id,
            'team_id' => $user?->team_id,
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => null,
            'subject_id' => null,
            'properties' => $properties,
        ]);
    }

    /**
     * @param array<string,mixed>|null $result
     * @param array<string,mixed> $requestMeta
     */
    private function storeRequest(Request $request, string $action, ?array $result, array $requestMeta, int $durationMs, string $status = 'success', ?string $error = null): void
    {
        $user = $request->user();
        $tokens = $result['tokens'] ?? null;
        $model = $result['model'] ?? null;
        $costPer1k = config('ai.pricing_usd_per_1k_tokens');
        $cost = null;
        if ($tokens !== null && $costPer1k !== null) {
            $cost = ((float) $tokens / 1000) * (float) $costPer1k;
        }

        AiRequest::create([
            'account_id' => $user?->account_id,
            'user_id' => $user?->id,
            'action' => $action,
            'model' => $model,
            'tokens' => $tokens,
            'cost_usd' => $cost,
            'duration_ms' => $durationMs,
            'status' => $status,
            'error_message' => $error,
            'request_meta' => $requestMeta,
            'response_meta' => $result ? ['model' => $model] : null,
        ]);

        $this->audit($user, $status === 'success' ? 'ai.'.$action.'.requested' : 'ai.'.$action.'.failed', [
            'model' => $model,
            'tokens' => $tokens,
            'duration_ms' => $durationMs,
            'error' => $error,
        ]);
    }
}
