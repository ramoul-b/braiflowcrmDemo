<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Webhook;
use App\Services\Api\ApiService;
use GuzzleHttp\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminWebhooksController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $acc = $request->user()->account_id;
        $items = Webhook::query()->where('account_id', $acc)->orderByDesc('created_at')->get();
        return ApiService::response(['message' => 'Webhooks', 'data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $acc = $request->user()->account_id;
        $data = $request->validate([
            'name' => ['nullable','string','max:120'],
            'url' => ['required','url','max:1024'],
            'headers' => ['array'],
            'events' => ['array'],
            'ip_allowlist' => ['array'],
        ]);
        $secret = Str::random(32);
        $wh = Webhook::create([
            'account_id' => $acc,
            'name' => isset($data['name']) ? trim((string) $data['name']) : null,
            'url' => $data['url'],
            'secret' => $secret,
            'headers_json' => $data['headers'] ?? [],
            'events_json' => $data['events'] ?? [],
            'ip_allowlist_json' => $data['ip_allowlist'] ?? [],
            'active' => true,
        ]);
        return ApiService::response(['message' => 'Webhook created', 'data' => $wh], 201);
    }

    public function update(Request $request, Webhook $webhook): JsonResponse
    {
        abort_unless($webhook->account_id === $request->user()->account_id, 404);
        $data = $request->validate([
            'name' => ['sometimes','nullable','string','max:120'],
            'url' => ['sometimes','url','max:1024'],
            'headers' => ['sometimes','array'],
            'events' => ['sometimes','array'],
            'ip_allowlist' => ['sometimes','array'],
            'active' => ['sometimes','boolean'],
        ]);
        $webhook->fill([
            'name' => array_key_exists('name', $data) ? (trim((string) ($data['name'] ?? '')) ?: null) : $webhook->name,
            'url' => $data['url'] ?? $webhook->url,
            'headers_json' => $data['headers'] ?? $webhook->headers_json,
            'events_json' => $data['events'] ?? $webhook->events_json,
            'ip_allowlist_json' => $data['ip_allowlist'] ?? $webhook->ip_allowlist_json,
            'active' => array_key_exists('active', $data) ? (bool) $data['active'] : $webhook->active,
        ])->save();
        try {
            /** @var \App\Models\User $actor */ $actor = $request->user();
            AuditLog::create([
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'actor_id' => $actor->id,
                'module' => 'webhooks',
                'action' => 'update',
                'target_id' => (string) $webhook->id,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => $data,
            ]);
        } catch (\Throwable) {}
        return ApiService::response(['message' => 'Webhook updated', 'data' => $webhook]);
    }

    public function destroy(Request $request, Webhook $webhook): \Illuminate\Http\Response
    {
        abort_unless($webhook->account_id === $request->user()->account_id, 404);
        $webhook->delete();
        try {
            /** @var \App\Models\User $actor */ $actor = $request->user();
            AuditLog::create([
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'actor_id' => $actor->id,
                'module' => 'webhooks',
                'action' => 'delete',
                'target_id' => (string) $webhook->id,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => null,
            ]);
        } catch (\Throwable) {}
        return response()->noContent();
    }

    public function rotate(Request $request, Webhook $webhook): JsonResponse
    {
        abort_unless($webhook->account_id === $request->user()->account_id, 404);
        $webhook->secret = Str::random(32);
        $webhook->save();
        try {
            /** @var \App\Models\User $actor */ $actor = $request->user();
            AuditLog::create([
                'account_id' => $actor->account_id,
                'team_id' => $actor->team_id,
                'actor_id' => $actor->id,
                'module' => 'webhooks',
                'action' => 'rotate',
                'target_id' => (string) $webhook->id,
                'ip' => $request->ip(),
                'ua' => (string) $request->userAgent(),
                'diff_json' => null,
            ]);
        } catch (\Throwable) {}
        return ApiService::response(['message' => 'Secret rotated', 'data' => ['secret' => $webhook->secret]]);
    }

    public function test(Request $request, Webhook $webhook): JsonResponse
    {
        abort_unless($webhook->account_id === $request->user()->account_id, 404);
        $client = new Client(['timeout' => 5]);
        $payload = [
            'event' => 'test.ping',
            'timestamp' => time(),
            'account_id' => (string) $request->user()->account_id,
        ];
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $sig = hash_hmac('sha256', $body ?: '', (string) $webhook->secret);

        $headers = array_merge([
            'Content-Type' => 'application/json',
            'X-Signature' => $sig,
        ], is_array($webhook->headers_json) ? $webhook->headers_json : []);

        try {
            $resp = $client->post($webhook->url, [ 'headers' => $headers, 'body' => $body ]);
            $status = $resp->getStatusCode();
            $webhook->last_delivery_at = now();
            $webhook->save();
            try {
                /** @var \App\Models\User $actor */ $actor = $request->user();
                AuditLog::create([
                    'account_id' => $actor->account_id,
                    'team_id' => $actor->team_id,
                    'actor_id' => $actor->id,
                    'module' => 'webhooks',
                    'action' => 'test_delivered',
                    'target_id' => (string) $webhook->id,
                    'ip' => $request->ip(),
                    'ua' => (string) $request->userAgent(),
                    'diff_json' => ['status' => $status],
                ]);
            } catch (\Throwable) {}
            return ApiService::response(['message' => 'Delivered', 'data' => ['status' => $status]]);
        } catch (\Throwable $e) {
            try {
                /** @var \App\Models\User $actor */ $actor = $request->user();
                AuditLog::create([
                    'account_id' => $actor->account_id,
                    'team_id' => $actor->team_id,
                    'actor_id' => $actor->id,
                    'module' => 'webhooks',
                    'action' => 'test_failed',
                    'target_id' => (string) $webhook->id,
                    'ip' => $request->ip(),
                    'ua' => (string) $request->userAgent(),
                    'diff_json' => ['error' => $e->getMessage()],
                ]);
            } catch (\Throwable) {}
            return ApiService::response(['message' => 'Delivery failed', 'data' => ['error' => $e->getMessage()]], 422);
        }
    }
}
