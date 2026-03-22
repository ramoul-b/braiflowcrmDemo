<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Quote;
use App\Services\Api\ApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $contact = $request->attributes->get('portal_contact');
        return ApiService::response([
            'message' => 'OK',
            'data' => [
                'id' => $contact->id,
                'name' => trim(($contact->first_name ?? '').' '.($contact->last_name ?? '')),
                'email' => $contact->email,
            ],
        ]);
    }

    public function quotes(Request $request): JsonResponse
    {
        $contact = $request->attributes->get('portal_contact');
        $items = Quote::query()
            ->where('account_id', $contact->account_id)
            ->where('contact_id', $contact->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id','number','status','currency','total','created_at'])
            ->map(fn ($q) => [
                'id' => $q->id,
                'number' => $q->number,
                'status' => $q->status,
                'currency' => $q->currency,
                'total' => (float) $q->total,
                'created_at' => optional($q->created_at)->toDateString(),
            ])->values()->all();
        return ApiService::response(['message' => 'OK', 'data' => $items]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $contact = $request->attributes->get('portal_contact');
        $items = Invoice::query()
            ->where('account_id', $contact->account_id)
            ->where('contact_id', $contact->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id','sequence_number','status','currency','total_ttc','created_at'])
            ->map(fn ($i) => [
                'id' => $i->id,
                'number' => $i->sequence_number,
                'status' => $i->status,
                'currency' => $i->currency,
                'total' => (float) ($i->total_ttc ?? 0),
                'created_at' => optional($i->created_at)->toDateString(),
            ])->values()->all();
        return ApiService::response(['message' => 'OK', 'data' => $items]);
    }

    public function invoicePdf(Request $request, Invoice $invoice)
    {
        $contact = $request->attributes->get('portal_contact');
        abort_unless($invoice->account_id === $contact->account_id && $invoice->contact_id === $contact->id, 404);
        if (! $invoice->pdf_path || (!\Storage::disk('local')->exists($invoice->pdf_path) && !\Storage::disk('public')->exists($invoice->pdf_path))) {
            // Generate if missing
            $pdf = app(\App\Services\PdfService::class)->renderInvoice($invoice);
            $full = $pdf['path'];
        } else {
            $disk = \Storage::disk('local')->exists($invoice->pdf_path) ? 'local' : 'public';
            $full = \Storage::disk($disk)->path($invoice->pdf_path);
        }
        $filename = 'invoice-'.$invoice->sequence_number.'.pdf';
        return response()->file($full, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function invoicePayIntent(Request $request, Invoice $invoice): JsonResponse
    {
        $contact = $request->attributes->get('portal_contact');
        abort_unless($invoice->account_id === $contact->account_id && $invoice->contact_id === $contact->id, 404);

        $amount = max(0.0, (float) ($invoice->balance_due ?? 0));
        $currency = $invoice->currency ?: 'EUR';
        if ($amount <= 0.0) {
            return ApiService::response(['message' => 'Nothing to pay', 'data' => ['amount' => $amount]], 422);
        }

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
                        'portal' => '1',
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
                // fallthrough to stub
            }
        }

        $clientSecret = 'pi_test_' . substr(base64_encode(random_bytes(8)), 0, 12) . '_secret_' . substr(base64_encode(random_bytes(8)), 0, 12);
        return ApiService::response(['message' => 'Payment intent created', 'data' => [
            'invoice_id' => $invoice->id,
            'amount' => $amount,
            'currency' => $currency,
            'client_secret' => $clientSecret,
            'provider' => 'stub',
        ]]);
    }

    public function quoteAccept(Request $request, Quote $quote): JsonResponse
    {
        $contact = $request->attributes->get('portal_contact');
        abort_unless($quote->account_id === $contact->account_id && $quote->contact_id === $contact->id, 404);
        if (! in_array($quote->status, ['sent','viewed','draft'], true)) {
            return ApiService::response(['message' => 'Invalid status'], 400);
        }
        $quote->status = 'accepted';
        $quote->save();
        return ApiService::response(['message' => 'Quote accepted']);
    }
}
