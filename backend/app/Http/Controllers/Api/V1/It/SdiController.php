<?php

namespace App\Http\Controllers\Api\V1\It;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\SdiMessage;
use App\Services\Api\ApiService;
use App\Services\Italy\SdiClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="IT SDI", description="SDI submission & status")
 * @OA\Schema(
 *   schema="SdiMessage",
 *   type="object",
 *   @OA\Property(property="id", type="string"),
 *   @OA\Property(property="status", type="string", description="pending|inviato|ack|nack|failed"),
 *   @OA\Property(property="description", type="string"),
 *   @OA\Property(property="received_at", type="string", format="date-time"),
 *   @OA\Property(property="created_at", type="string", format="date-time"),
 *   @OA\Property(property="attempts", type="integer"),
 *   @OA\Property(property="last_attempt_at", type="string", format="date-time")
 * )
 */
class SdiController extends Controller
{
    /**
     * @OA\Post(
     *   path="/api/v1/it/fpa/invoices/{id}/send",
     *   tags={"IT SDI"},
     *   summary="Send invoice to SDI (stub)",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="retry", in="query", required=false, description="Mark as manual retry (increments attempts)", @OA\Schema(type="boolean")),
     *   @OA\Parameter(name="Idempotency-Key", in="header", required=false, description="If provided, a duplicate key returns the last submission (idempotent)", @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Submission created or reused (idempotent)")
     * )
     */
    public function send(Invoice $invoice, SdiClientService $client): JsonResponse
    {
        $this->authorize('view', $invoice);
        $retry = request()->boolean('retry', false);
        $last = \App\Models\SdiMessage::query()->where('invoice_id', $invoice->id)->orderByDesc('created_at')->first();
        // Idempotency: if a key is provided and a previous message has same key, reuse it
        $idem = (string) (request()->header('Idempotency-Key', '') ?: request()->input('idempotency_key', ''));
        if ($idem !== '' && $last && is_array($last->payload_json) && ($last->payload_json['idempotency_key'] ?? null) === $idem && ! $retry) {
            return ApiService::response(['message' => 'SDI submission (idempotent)', 'data' => [
                'identificativo_sdi' => $last->identificativo_sdi,
                'status' => $last->status,
                'attempts' => (int) $last->attempts,
                'retry' => false,
            ]]);
        }
        $msg = $client->send($invoice);
        if ($retry) {
            $msg->attempts = (int) (($last?->attempts ?? 0) + 1);
            $msg->last_attempt_at = now();
            $msg->description = trim(($msg->description ?? '').' manual_retry');
            $msg->save();
        }
        // Audit
        \App\Models\AuditLog::create([
            'account_id' => $invoice->account_id,
            'team_id' => $invoice->team_id,
            'user_id' => request()->user()?->id,
            'action' => 'invoice.sdi_submitted',
            'subject_type' => \App\Models\Invoice::class,
            'subject_id' => $invoice->id,
            'properties' => ['identificativo_sdi' => $msg->identificativo_sdi],
        ]);
        return ApiService::response(['message' => 'SDI submission created', 'data' => [
            'identificativo_sdi' => $msg->identificativo_sdi,
            'status' => $msg->status,
            'attempts' => (int) $msg->attempts,
            'retry' => $retry,
        ]]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/it/fpa/invoices/{id}/status",
     *   tags={"IT SDI"},
     *   summary="Get SDI status for invoice",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Status + timeline of SDI messages (esiti)", @OA\JsonContent(type="object",
     *     @OA\Property(property="message", type="string"),
     *     @OA\Property(property="data", type="object",
     *       @OA\Property(property="status", type="string"),
     *       @OA\Property(property="identificativo_sdi", type="string"),
     *       @OA\Property(property="messages", type="array", @OA\Items(ref="#/components/schemas/SdiMessage"))
     *     )
     *   ))
     * )
     */
    public function status(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);
        $messages = SdiMessage::query()->where('invoice_id', $invoice->id)->orderByDesc('created_at')->get(['id','identificativo_sdi','status','description','received_at','created_at','attempts','last_attempt_at']);
        $last = $messages->first();
        return ApiService::response(['message' => 'Status', 'data' => [
            'status' => $last?->status ?? 'none',
            'identificativo_sdi' => $last?->identificativo_sdi,
            'messages' => $messages->map(fn ($m) => [
                'id' => $m->id,
                'status' => $m->status,
                'description' => $m->description,
                'received_at' => optional($m->received_at)->toISOString(),
                'created_at' => optional($m->created_at)->toISOString(),
                'attempts' => (int) ($m->attempts ?? 0),
                'last_attempt_at' => optional($m->last_attempt_at)->toISOString(),
            ])->values(),
        ]]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/it/fpa/webhooks/sdi",
     *   tags={"IT SDI"},
     *   summary="Webhook from SDI (stub)",
     *   @OA\Parameter(name="X-SDI-Signature", in="header", required=false, description="HMAC signature (sha256=...) when italy.sdi.webhook_secret configured", @OA\Schema(type="string")),
     *   @OA\RequestBody(@OA\JsonContent(type="object",
     *      @OA\Property(property="identificativo_sdi", type="string"),
     *      @OA\Property(property="status", type="string", enum={"ack","nack"})
     *   )),
     *   @OA\Response(response=200, description="ok")
     * )
     */
    public function webhook(Request $request): JsonResponse
    {
        // Optional IP allowlist
        $allow = (array) (config('webhooks.sdi_allowlist') ?? []);
        if (! empty($allow) && ! in_array((string) $request->ip(), $allow, true)) {
            return ApiService::response(['message' => 'Forbidden'], 403);
        }
        // Optional HMAC verification
        $secret = (string) config('italy.sdi.webhook_secret', '');
        $header = (string) config('italy.sdi.signature_header', 'X-SDI-Signature');
        if ($secret !== '') {
            $signature = (string) $request->header($header, '');
            $payload = $request->getContent();
            $expected = 'sha256=' . hash_hmac('sha256', $payload, $secret);
            if (! hash_equals($expected, $signature)) {
                return ApiService::response(['message' => 'Invalid signature'], 400);
            }
            // Replay protection using signature hash
            $ttl = max(60, (int) config('webhooks.replay_ttl_seconds', 600));
            $key = 'wh:sdi:'.sha1($signature);
            if (! Cache::add($key, 1, $ttl)) {
                return ApiService::response(['message' => 'Duplicate'], 409);
            }
        }

        $idSdi = (string) $request->input('identificativo_sdi', '');
        $status = (string) $request->input('status', '');
        if ($idSdi === '' || ! in_array($status, ['ack','nack'], true)) {
            return ApiService::response(['message' => 'Bad request'], 400);
        }
        /** @var SdiMessage|null $existing */
        $existing = SdiMessage::query()->where('identificativo_sdi', $idSdi)->orderByDesc('created_at')->first();
        if (! $existing) {
            // In stub mode, accept webhook even if source message not found
            return ApiService::response(['message' => 'ok']);
        }
        // Create a new esito row to keep a history
        $msg = SdiMessage::query()->create([
            'account_id' => $existing->account_id,
            'invoice_id' => $existing->invoice_id,
            'identificativo_sdi' => $idSdi,
            'status' => $status,
            'response_json' => ['received' => now()->toISOString(), 'status' => $status],
            'received_at' => now(),
            'description' => '',
        ]);
        // Audit
        \App\Models\AuditLog::create([
            'account_id' => $existing->account_id,
            'team_id' => null,
            'user_id' => null,
            'action' => $status === 'ack' ? 'invoice.sdi_accepted' : 'invoice.sdi_rejected',
            'subject_type' => \App\Models\Invoice::class,
            'subject_id' => $existing->invoice_id,
            'properties' => ['identificativo_sdi' => $idSdi],
        ]);
        // Update invoice status based on esito
        $invoice = \App\Models\Invoice::query()->find($existing->invoice_id);
        if ($invoice) {
            if ($status === 'ack') {
                $invoice->status = 'sent';
            } elseif ($status === 'nack') {
                $invoice->status = 'rejected';
            }
            $invoice->save();
        }
        return ApiService::response(['message' => 'ok']);
    }
}
