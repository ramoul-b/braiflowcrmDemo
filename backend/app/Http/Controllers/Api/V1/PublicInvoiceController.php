<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Services\Api\ApiService;
use App\Services\InvoicePublicLinkService;
use App\Services\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Public Invoices", description="Endpoints publics pour consulter/régler une facture")
 */
class PublicInvoiceController extends Controller
{
    public function __construct(private readonly InvoicePublicLinkService $links, private readonly PdfService $pdf)
    {
    }

    /**
     * @OA\Get(
     *   path="/api/v1/public/invoices/{token}",
     *   tags={"Public Invoices"},
     *   @OA\Parameter(name="token", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Facture publique retournée")
     * )
     */
    public function show(string $token): JsonResponse
    {
        $result = $this->links->validate($token);
        if (! $result['valid']) {
            return ApiService::response(['message' => 'Invalid token', 'data' => ['reason' => $result['reason'] ?? 'invalid']], 404);
        }
        /** @var Invoice $invoice */
        $invoice = $result['invoice'];

        if (! $invoice->pdf_path || ! Storage::disk('local')->exists($invoice->pdf_path)) {
            $this->pdf->renderInvoice($invoice);
        }

        AuditLog::create([
            'account_id' => $invoice->account_id,
            'team_id' => $invoice->team_id,
            'user_id' => null,
            'action' => 'invoice.viewed',
            'subject_type' => Invoice::class,
            'subject_id' => $invoice->id,
            'properties' => ['public' => true],
        ]);

        return ApiService::response(['message' => 'Invoice', 'data' => InvoiceResource::make($invoice->loadMissing(['lines']))->resolve()]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/public/invoices/{token}/pdf",
     *   tags={"Public Invoices"},
     *   @OA\Parameter(name="token", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="PDF public (inline)")
     * )
     */
    public function pdf(string $token)
    {
        $result = $this->links->validate($token);
        if (! $result['valid']) {
            abort(404);
        }
        /** @var Invoice $invoice */
        $invoice = $result['invoice'];

        if (! $invoice->pdf_path || ! Storage::disk('local')->exists($invoice->pdf_path)) {
            $this->pdf->renderInvoice($invoice);
            $invoice->refresh();
        }

        $path = Storage::disk('local')->path($invoice->pdf_path);
        $filename = 'invoice-' . ($invoice->sequence_number ?: $invoice->id) . '.pdf';
        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/public/invoices/{token}/pay-intent",
     *   tags={"Public Invoices"},
     *   summary="Créer une intention de paiement pour une facture (mode test/stub)",
     *   @OA\Parameter(name="token", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Intent créé (stub)")
     * )
     */
    public function payIntent(string $token, Request $request): JsonResponse
    {
        $result = $this->links->validate($token);
        if (! $result['valid']) {
            return ApiService::response(['message' => 'Invalid token', 'data' => ['reason' => $result['reason'] ?? 'invalid']], 404);
        }
        /** @var Invoice $invoice */
        $invoice = $result['invoice'];

        // Compute remaining balance as positive amount due
        $amount = max(0.0, (float) $invoice->balance_due);
        $currency = $invoice->currency ?: 'EUR';

        if ($amount <= 0.0) {
            return ApiService::response(['message' => 'Nothing to pay', 'data' => ['amount' => $amount]], 422);
        }

        // Stripe integration if available
        $secret = (string) (config('invoices.stripe.secret') ?? '');
        if (class_exists(\Stripe\StripeClient::class) && $secret !== '') {
            try {
                $client = new \Stripe\StripeClient($secret);
                $pi = $client->paymentIntents->create([
                    'amount' => (int) round($amount * 100),
                    'currency' => strtolower($currency),
                    'metadata' => [
                        'invoice_id' => (string) $invoice->id,
                        'account_id' => (string) $invoice->account_id,
                    ],
                    'automatic_payment_methods' => ['enabled' => true],
                ]);
                return ApiService::response(['message' => 'Payment intent created', 'data' => [
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'currency' => $currency,
                    'client_secret' => $pi->client_secret,
                    'provider' => 'stripe',
                ]]);
            } catch (\Throwable $e) {
                // Fallback to stub if Stripe fails
            }
        }

        // Stub client_secret when Stripe not available
        $clientSecret = 'pi_test_' . substr(base64_encode(random_bytes(8)), 0, 12) . '_secret_' . substr(base64_encode(random_bytes(8)), 0, 12);
        return ApiService::response(['message' => 'Payment intent created', 'data' => [
            'invoice_id' => $invoice->id,
            'amount' => $amount,
            'currency' => $currency,
            'client_secret' => $clientSecret,
            'provider' => 'stub',
        ]]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/public/invoices/{token}/checkout-session",
     *   tags={"Public Invoices"},
     *   summary="Créer une session Stripe Checkout et retourner l'URL de redirection",
     *   @OA\Parameter(name="token", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\RequestBody(@OA\JsonContent(type="object",
     *     @OA\Property(property="return_url", type="string", description="URL de retour côté Front sans query"))
     *   ),
     *   @OA\Response(response=200, description="Checkout session créée")
     * )
     */
    public function checkoutSession(string $token, Request $request): JsonResponse
    {
        $result = $this->links->validate($token);
        if (! $result['valid']) {
            return ApiService::response(['message' => 'Invalid token', 'data' => ['reason' => $result['reason'] ?? 'invalid']], 404);
        }
        /** @var Invoice $invoice */
        $invoice = $result['invoice'];

        $amount = max(0.0, (float) $invoice->balance_due);
        if ($amount <= 0.0) {
            return ApiService::response(['message' => 'Nothing to pay', 'data' => ['amount' => $amount]], 422);
        }
        $currency = $invoice->currency ?: 'EUR';

        $secret = (string) (config('invoices.stripe.secret') ?? '');
        if (! class_exists(\Stripe\StripeClient::class) || $secret === '') {
            return ApiService::response(['message' => 'Stripe not configured'], 422);
        }

        $return = (string) $request->input('return_url', url('/public/invoices/'.$token));
        $successUrl = $return.(str_contains($return, '?') ? '&' : '?').'status=success';
        $cancelUrl = $return.(str_contains($return, '?') ? '&' : '?').'status=cancel';

        try {
            $client = new \Stripe\StripeClient($secret);
            $session = $client->checkout->sessions->create([
                'mode' => 'payment',
                'line_items' => [[
                    'price_data' => [
                        'currency' => strtolower($currency),
                        'product_data' => ['name' => 'Invoice #'.($invoice->sequence_number ?: $invoice->id)],
                        'unit_amount' => (int) round($amount * 100),
                    ],
                    'quantity' => 1,
                ]],
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => [
                    'invoice_id' => (string) $invoice->id,
                    'account_id' => (string) $invoice->account_id,
                ],
            ]);

            return ApiService::response(['message' => 'Checkout session created', 'data' => [
                'url' => $session->url,
                'provider' => 'stripe',
            ]]);
        } catch (\Throwable $e) {
            return ApiService::response(['message' => 'Stripe error', 'data' => ['error' => $e->getMessage()]], 500);
        }
    }
}
