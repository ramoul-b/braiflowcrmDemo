<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Api\ApiService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        // Optional IP allowlist
        $allow = (array) (config('webhooks.stripe_allowlist') ?? []);
        if (! empty($allow) && ! in_array((string) $request->ip(), $allow, true)) {
            return ApiService::response(['message' => 'Forbidden'], 403);
        }
        $secret = (string) (config('invoices.stripe.webhook_secret') ?? '');
        if ($secret === '') {
            // Webhook not configured; ignore silently
            return ApiService::response(['message' => 'Webhook disabled'], 200);
        }

        $sigHeader = (string) $request->header('Stripe-Signature', '');
        $payload = $request->getContent();

        if (! $this->verifySignature($payload, $sigHeader, $secret)) {
            return ApiService::response(['message' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            return ApiService::response(['message' => 'Invalid payload'], 400);
        }

        $type = (string) ($event['type'] ?? '');
        // Replay protection using event id
        $id = (string) ($event['id'] ?? '');
        $ttl = max(60, (int) config('webhooks.replay_ttl_seconds', 600));
        if ($id !== '') {
            $key = 'wh:stripe:'.$id;
            if (! Cache::add($key, 1, $ttl)) {
                return ApiService::response(['message' => 'Duplicate'], 409);
            }
        }
        if ($type === 'payment_intent.succeeded') {
            $pi = (array) ($event['data']['object'] ?? []);
            $metadata = (array) ($pi['metadata'] ?? []);
            $invoiceId = (string) ($metadata['invoice_id'] ?? '');
            $amountReceived = (int) ($pi['amount_received'] ?? 0);
            $currency = (string) ($pi['currency'] ?? 'eur');

            if ($invoiceId !== '' && $amountReceived > 0) {
                /** @var Invoice|null $invoice */
                $invoice = Invoice::query()->find($invoiceId);
                if ($invoice) {
                    try {
                        app(PaymentService::class)->create($invoice, [
                            'amount' => round($amountReceived / 100, 2),
                            'method' => 'card',
                            'notes' => 'stripe:'.$pi['id'],
                        ]);
                    } catch (\Throwable $e) {
                        Log::error('Stripe webhook payment create failed: '.$e->getMessage(), ['invoice_id' => $invoiceId]);
                    }
                }
            }
        }

        return ApiService::response(['message' => 'ok']);
    }

    private function verifySignature(string $payload, string $sigHeader, string $secret): bool
    {
        // Stripe-Signature format: t=timestamp,v1=signature
        $parts = [];
        foreach (explode(',', $sigHeader) as $item) {
            $kv = explode('=', trim($item), 2);
            if (count($kv) === 2) {
                $parts[$kv[0]] = $kv[1];
            }
        }
        if (empty($parts['t']) || empty($parts['v1'])) {
            return false;
        }
        $signedPayload = $parts['t'].'.'.$payload;
        $computed = hash_hmac('sha256', $signedPayload, $secret);
        return hash_equals($computed, $parts['v1']);
    }
}
