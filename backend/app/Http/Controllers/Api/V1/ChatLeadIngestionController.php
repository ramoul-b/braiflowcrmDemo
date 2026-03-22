<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Webhook;
use App\Services\Api\ApiService;
use App\Services\Integrations\ChatLeadIngestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ChatLeadIngestionController extends Controller
{
    public function __invoke(Request $request, Webhook $webhook, ChatLeadIngestionService $service): JsonResponse
    {
        if (! $webhook->active) {
            return ApiService::response(['message' => 'Webhook inactive'], 404);
        }

        if (! $this->isAllowedIp($request, $webhook)) {
            return ApiService::response(['message' => 'Forbidden'], 403);
        }
        if (! $this->verifySignature($request, $webhook)) {
            return ApiService::response(['message' => 'Invalid signature'], 400);
        }

        $validator = Validator::make($request->all(), [
            'event' => ['nullable', 'string', 'max:120'],
            'conversation_id' => ['required', 'string', 'max:191'],
            'source' => ['nullable', 'string', 'max:120'],
            'captured_at' => ['nullable', 'date'],
            'contact' => ['nullable', 'array'],
            'contact.name' => ['nullable', 'string', 'max:191'],
            'contact.email' => ['nullable', 'email:rfc', 'max:191'],
            'contact.phone' => ['nullable', 'string', 'max:60'],
            'company' => ['nullable', 'array'],
            'company.name' => ['nullable', 'string', 'max:191'],
            'company.website' => ['nullable', 'string', 'max:255'],
            'company.domain' => ['nullable', 'string', 'max:191'],
            'lead' => ['nullable', 'array'],
            'lead.intent' => ['nullable', 'string', 'max:120'],
            'lead.budget' => ['nullable', 'numeric', 'min:0'],
            'lead.timeline' => ['nullable', 'string', 'max:120'],
            'lead.score' => ['nullable', 'integer', 'between:0,100'],
            'lead.summary' => ['nullable', 'string', 'max:4000'],
            'lead.currency' => ['nullable', 'string', 'size:3'],
            'messages' => ['nullable', 'array'],
            'messages.*.role' => ['required_with:messages', 'string', 'max:40'],
            'messages.*.text' => ['required_with:messages', 'string', 'max:4000'],
        ]);

        if ($validator->fails()) {
            return ApiService::response([
                'message' => 'Validation failed',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $eventName = trim((string) ($validator->validated()['event'] ?? 'chat.lead.capture'));
        if (! $this->isAllowedEvent($webhook, $eventName)) {
            return ApiService::response(['message' => 'Event not allowed for this webhook'], 422);
        }

        $idempotencyKey = trim((string) $request->header('Idempotency-Key', ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = trim((string) $request->input('conversation_id'));
        }

        try {
            $result = $service->ingest($webhook, $validator->validated(), $idempotencyKey);

            return ApiService::response([
                'message' => $result['idempotent'] ? 'Chat lead already ingested' : 'Chat lead ingested',
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            Log::error('chat.lead.ingest.failed', [
                'webhook_id' => (string) $webhook->id,
                'account_id' => (string) $webhook->account_id,
                'error' => $e->getMessage(),
            ]);

            return ApiService::response(['message' => 'Unable to ingest chat lead'], 500);
        }
    }

    private function isAllowedIp(Request $request, Webhook $webhook): bool
    {
        $allow = is_array($webhook->ip_allowlist_json) ? $webhook->ip_allowlist_json : [];
        return empty($allow) || in_array((string) $request->ip(), $allow, true);
    }

    private function verifySignature(Request $request, Webhook $webhook): bool
    {
        $signature = trim((string) $request->header('X-Signature', ''));
        if ($signature === '') {
            return false;
        }

        $payload = $request->getContent();
        $rawExpected = hash_hmac('sha256', $payload, (string) $webhook->secret);
        $prefixedExpected = 'sha256='.$rawExpected;

        return hash_equals($rawExpected, $signature) || hash_equals($prefixedExpected, $signature);
    }

    private function isAllowedEvent(Webhook $webhook, string $eventName): bool
    {
        $events = is_array($webhook->events_json) ? array_values(array_filter($webhook->events_json, 'is_string')) : [];
        if (empty($events)) {
            return true;
        }

        return in_array('*', $events, true) || in_array($eventName, $events, true);
    }
}
