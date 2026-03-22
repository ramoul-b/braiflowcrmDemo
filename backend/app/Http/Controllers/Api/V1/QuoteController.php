<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuoteRequest;
use App\Http\Requests\UpdateQuoteRequest;
use App\Http\Resources\QuoteResource;
use App\Models\Deal;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Services\Api\ApiService;
use App\Services\PdfService;
use App\Services\QuoteMailService;
use App\Services\QuoteNumberingService;
use App\Services\QuoteTotalsService;
use App\Services\QuotePublicLinkService;
use App\Services\InvoiceService;
use App\Services\InvoiceNumberingService;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Events\InvoiceCreatedFromQuote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\Tag(name="Quotes", description="Devis")
 */
class QuoteController extends Controller
{
    public function __construct(
        private readonly QuoteTotalsService $totals,
        private readonly QuoteNumberingService $numbering,
        private readonly PdfService $pdf,
        private readonly QuoteMailService $mailer,
        private readonly InvoiceService $invoices,
        private readonly InvoiceNumberingService $invoiceNumbering,
    ) {
        $this->authorizeResource(Quote::class, 'quote');
    }

    /**
     * @OA\Get(
     *   path="/api/v1/quotes",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="q", in="query", required=false, description="Recherche number/company/contact", @OA\Schema(type="string")),
     *   @OA\Parameter(name="owner_id", in="query", required=false, @OA\Schema(type="integer")),
     *   @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *   @OA\Parameter(name="sort", in="query", required=false, description="Tri: created_at|number|total, préfixer par - pour desc", @OA\Schema(type="string")),
     *   @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=20)),
     *   @OA\Response(response=200, description="Liste paginée de devis")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Quote::query()->with(['owner:id,name', 'team:id,name', 'company:id,name', 'contact:id,first_name,last_name']);
        if ($request->has('team_id')) {
            $query->where('team_id', $request->query('team_id'));
        }
        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('owner_id')) {
            $query->where('owner_id', (int) $request->query('owner_id'));
        }
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                  ->orWhereHas('company', function ($q2) use ($search) {
                      $q2->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('contact', function ($q3) use ($search) {
                      $q3->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%");
                  });
            });
        }
        $sort = (string) $request->query('sort', '-created_at');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');
        $allowed = ['created_at', 'number', 'total'];
        if (! in_array($column, $allowed, true)) {
            $column = 'created_at';
            $direction = 'desc';
        }
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));
        $quotes = $query->orderBy($column, $direction)->paginate($perPage);
        $payload = QuoteResource::collection($quotes)->response()->getData(true);
        return ApiService::response(['message' => 'Quotes retrieved successfully', 'data' => $payload]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=201, description="Devis créé")
     * )
     */
    public function store(StoreQuoteRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Multi-tenant inference
        $user = $request->user();
        $data['account_id'] = $user->account_id;
        $data['team_id'] = $user->team_id;
        $data['owner_id'] = $user->id;
        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }

        // Prefill from deal if provided
        if (!empty($data['deal_id'])) {
            $deal = Deal::query()->find($data['deal_id']);
            if ($deal) {
                $data['company_id'] = $data['company_id'] ?? $deal->company_id;
                $data['contact_id'] = $data['contact_id'] ?? $deal->contact_id;
                $data['currency'] = strtoupper($data['currency'] ?? $deal->currency ?? 'EUR');
            }
        }

        if (empty($data['number'])) {
            $data['number'] = $this->numbering->nextNumber($data['account_id']);
        }

        try {
            $quote = DB::transaction(function () use ($data) {
                $lines = $data['lines'] ?? [];
                unset($data['lines']);

                $quote = Quote::query()->create($data);

                foreach ($lines as $idx => $line) {
                    QuoteLine::query()->create([
                        'quote_id' => $quote->id,
                        'product_id' => $line['product_id'] ?? null,
                        'description' => $line['description'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'discount_type' => $line['discount_type'] ?? 'none',
                        'discount_value' => $line['discount_value'] ?? 0,
                        'tax_id' => $line['tax_id'] ?? null,
                        'position' => $line['position'] ?? $idx,
                    ]);
                }

                $this->totals->recalc($quote);

                return $quote->load(['owner:id,name', 'team:id,name', 'company:id,name', 'contact:id,first_name,last_name', 'lines.product']);
            });
        } catch (\Throwable $e) {
            \Log::error('quotes.store.exception', [
                'user_id' => $user->id ?? null,
                'account_id' => $user->account_id ?? null,
                'message' => $e->getMessage(),
            ]);
            return ApiService::response(['message' => 'Unable to create quote', 'error' => $e->getMessage()], 500);
        }

        return ApiService::response(['message' => 'Quote created', 'data' => QuoteResource::make($quote)->resolve()], 201);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/quotes/{id}",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Devis retourné")
     * )
     */
    public function show(Quote $quote): JsonResponse
    {
        $quote->load(['owner:id,name', 'team:id,name', 'company:id,name', 'contact:id,first_name,last_name', 'lines.product']);
        return ApiService::response(['message' => 'Quote retrieved', 'data' => QuoteResource::make($quote)->resolve()]);
    }

    /**
     * @OA\Put(
     *   path="/api/v1/quotes/{id}",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Devis mis à jour")
     * )
     */
    public function update(UpdateQuoteRequest $request, Quote $quote): JsonResponse
    {
        $data = $request->validated();
        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }

        $quote = DB::transaction(function () use ($quote, $data) {
            $lines = $data['lines'] ?? null;
            unset($data['lines']);

            $quote->update($data);

            if (is_array($lines)) {
                // replace lines
                $quote->lines()->delete();
                foreach ($lines as $idx => $line) {
                    QuoteLine::query()->create([
                        'quote_id' => $quote->id,
                        'product_id' => $line['product_id'] ?? null,
                        'description' => $line['description'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'discount_type' => $line['discount_type'] ?? 'none',
                        'discount_value' => $line['discount_value'] ?? 0,
                        'tax_id' => $line['tax_id'] ?? null,
                        'position' => $line['position'] ?? $idx,
                    ]);
                }
            }

            $this->totals->recalc($quote);
            return $quote->load(['owner:id,name', 'team:id,name', 'company:id,name', 'contact:id,first_name,last_name', 'lines.product']);
        });

        return ApiService::response(['message' => 'Quote updated', 'data' => QuoteResource::make($quote)->resolve()]);
    }

    /**
     * @OA\Delete(
     *   path="/api/v1/quotes/{id}",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=204, description="Supprimé")
     * )
     */
    public function destroy(Quote $quote): \Illuminate\Http\Response
    {
        $quote->delete();
        return response()->noContent();
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes/{id}/pdf",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="PDF généré")
     * )
     */
    public function pdf(Quote $quote)
    {
        $this->authorize('update', $quote);
        $this->authorize('export', $quote);
        $result = $this->pdf->renderQuote($quote);
        $quote->refresh();

        $fullPath = $result['path'];
        $filename = 'quote-' . ($quote->number ?? $quote->id) . '.pdf';

        $accept = (string) request()->header('accept', '');
        $forceDownload = filter_var(request()->query('download'), FILTER_VALIDATE_BOOLEAN);
        $wantsPdf = str_contains($accept, 'application/pdf') || $forceDownload;
        if ($wantsPdf) {
            $disposition = $forceDownload ? 'attachment' : 'inline';
            return response()->file($fullPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            ]);
        }

        return ApiService::response(['message' => 'Quote PDF generated', 'data' => [
            'url' => $result['url'],
            'path' => $result['path'],
            'filename' => $filename,
            'preview_url' => url('/api/v1/quotes/'.$quote->id.'/preview'),
            'quote' => QuoteResource::make($quote->load('lines.product'))->resolve(),
        ]]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/quotes/{id}/pdf",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="PDF généré (ou régénéré)")
     * )
     */
    public function pdfGet(Quote $quote)
    {
        return $this->pdf($quote);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/quotes/{id}/preview",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="HTML preview")
     * )
     */
    public function preview(Quote $quote)
    {
        $this->authorize('update', $quote);
        $viewData = $this->pdf->buildQuoteViewData($quote);
        return response()->view('pdf.quote', $viewData);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/quotes/{id}/public-link",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Lien public généré")
     * )
     */
    public function publicLink(Request $request, Quote $quote, QuotePublicLinkService $links): JsonResponse
    {
        $this->authorize('update', $quote);
        $this->authorize('send', $quote);
        $token = $links->generate($quote);
        $ttl = (int) config('quotes.public_token_ttl', 7 * 24 * 60 * 60);
        $expiresAt = now()->addSeconds(max(60, $ttl))->toISOString();
        $url = url('/api/v1/public/quotes/'.$token);
        return ApiService::response(['message' => 'Public link generated', 'data' => [
            'token' => $token,
            'url' => $url,
            'expires_at' => $expiresAt,
        ]]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes/{id}/send",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Devis mis en envoi")
     * )
     */
    public function send(Request $request, Quote $quote): JsonResponse
    {
        $this->authorize('update', $quote);
        $this->authorize('send', $quote);
        $payload = $request->validate([
            'to' => ['required'],
            'cc' => ['nullable'],
            'subject' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
        ]);

        // Approval gate: block send if awaiting approval or required but not approved
        $approval = (array) ($quote->custom_json['approval'] ?? []);
        if (($approval['required'] ?? false) && (($approval['status'] ?? 'pending') !== 'approved')) {
            return ApiService::response(['message' => 'Quote discount not approved'], 422);
        }

        if (! $quote->pdf_path) {
            $this->pdf->renderQuote($quote);
        }

        // Defaults for email
        $payload['subject'] = $payload['subject'] ?? __('Devis :number', ['number' => $quote->number ?? $quote->id]);
        $payload['body'] = $payload['body'] ?? __('Veuillez trouver ci-joint le devis :number', ['number' => $quote->number ?? $quote->id]);

        $this->mailer->queueSend($quote->fresh(), $payload);

        // Mark as sent and log
        $quote->status = 'sent';
        $quote->save();
        $u = $request->user();
        \App\Models\AuditLog::create([
            'account_id' => $u->account_id,
            'team_id' => $u->team_id,
            'user_id' => $u->id,
            'action' => 'quote.sent',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => ['quote_id' => $quote->id],
        ]);
        return ApiService::response(['message' => 'Quote queued for sending']);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes/{id}/submit_for_approval",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Soumis pour approbation")
     * )
     */
    public function submitForApproval(Request $request, Quote $quote): JsonResponse
    {
        $this->authorize('update', $quote);

        // Compute total discount
        $quote->load('lines');
        $totalDiscount = 0.0;
        foreach ($quote->lines as $line) {
            $qty = (float) $line->quantity;
            $unit = (float) $line->unit_price;
            $base = $qty * $unit;
            $discount = 0.0;
            if ($line->discount_type === 'percent') {
                $discount = max(0.0, min(100.0, (float) $line->discount_value)) * $base / 100.0;
            } elseif ($line->discount_type === 'amount') {
                $discount = max(0.0, min((float) $line->discount_value, $base));
            }
            $totalDiscount += $discount;
        }

        $threshold = (float) config('quotes.discount_approval_threshold', 0.0);
        $required = $totalDiscount > $threshold;
        $custom = (array) $quote->custom_json;
        $custom['approval'] = [
            'required' => $required,
            'status' => $required ? 'pending' : 'not_required',
            'total_discount' => round($totalDiscount, 2),
            'threshold' => $threshold,
        ];
        $quote->custom_json = $custom;
        if ($required) {
            $quote->status = 'awaiting_approval';
        }
        $quote->save();

        $u = $request->user();
        \App\Models\AuditLog::create([
            'account_id' => $u->account_id,
            'team_id' => $u->team_id,
            'user_id' => $u->id,
            'action' => 'quote.submitted_for_approval',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => ['required' => $required, 'total_discount' => round($totalDiscount, 2)],
        ]);

        return ApiService::response(['message' => $required ? 'Quote submitted for approval' : 'Approval not required', 'data' => QuoteResource::make($quote)->resolve()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes/{id}/approve",
     *   tags={"Quotes"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Remise approuvée")
     * )
     */
    public function approve(Request $request, Quote $quote): JsonResponse
    {
        $this->authorize('update', $quote);
        $this->authorize('approveDiscount', $quote);

        $custom = (array) $quote->custom_json;
        $approval = (array) ($custom['approval'] ?? []);
        $approval['status'] = 'approved';
        $approval['approved_by'] = $request->user()->id;
        $approval['approved_at'] = now()->toISOString();
        $approval['required'] = (bool) ($approval['required'] ?? true);
        $custom['approval'] = $approval;
        $quote->custom_json = $custom;
        if ($quote->status === 'awaiting_approval') {
            $quote->status = 'draft';
        }
        $quote->save();

        $u = $request->user();
        \App\Models\AuditLog::create([
            'account_id' => $u->account_id,
            'team_id' => $u->team_id,
            'user_id' => $u->id,
            'action' => 'quote.approved',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => [],
        ]);

        return ApiService::response(['message' => 'Quote discount approved', 'data' => QuoteResource::make($quote)->resolve()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes/{id}/reject",
     *   tags={"Quotes"},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Remise rejetée")
     * )
     */
    public function reject(Request $request, Quote $quote): JsonResponse
    {
        $this->authorize('update', $quote);
        $this->authorize('approveDiscount', $quote);

        $custom = (array) $quote->custom_json;
        $approval = (array) ($custom['approval'] ?? []);
        $approval['status'] = 'rejected';
        $approval['rejected_by'] = $request->user()->id;
        $approval['rejected_at'] = now()->toISOString();
        $approval['required'] = (bool) ($approval['required'] ?? true);
        $custom['approval'] = $approval;
        $quote->custom_json = $custom;
        if ($quote->status === 'awaiting_approval') {
            $quote->status = 'draft';
        }
        $quote->save();

        $u = $request->user();
        \App\Models\AuditLog::create([
            'account_id' => $u->account_id,
            'team_id' => $u->team_id,
            'user_id' => $u->id,
            'action' => 'quote.rejected',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => [],
        ]);

        return ApiService::response(['message' => 'Quote discount rejected', 'data' => QuoteResource::make($quote)->resolve()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes/{id}/convert-to-invoice",
     *   tags={"Quotes"},
     *   summary="Convertir un devis accepté en facture",
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Facture créée depuis le devis"),
     *   @OA\Response(response=422, description="Le devis doit être accepté")
     * )
     */
    public function convertToInvoice(Request $request, Quote $quote): JsonResponse
    {
        $this->authorize('update', $quote);
        $this->authorize('convertToInvoice', $quote);

        if ($quote->status !== 'accepted') {
            return ApiService::response(['message' => 'Quote must be accepted to convert'], 422);
        }

        $quote->load(['lines.tax']);

        // Prepare invoice payload, applying line-level discounts into net unit price
        $lines = [];
        foreach ($quote->lines as $idx => $line) {
            $qty = max(0.0, (float) $line->quantity);
            $unit = (float) $line->unit_price;
            $base = $qty * $unit;
            $discount = 0.0;
            if ($line->discount_type === 'percent') {
                $discount = max(0.0, min(100.0, (float) $line->discount_value)) * $base / 100.0;
            } elseif ($line->discount_type === 'amount') {
                $discount = max(0.0, min((float) $line->discount_value, $base));
            }
            $netBase = max(0.0, $base - $discount);
            $netUnit = $qty > 0 ? round($netBase / $qty, 2) : 0.0;
            $rate = $line->tax?->rate !== null ? (float) $line->tax->rate : (float) $line->tax_rate_cache;
            $lines[] = [
                'product_id' => $line->product_id,
                'description' => $line->description,
                'qty' => $qty,
                'unit_price' => $netUnit,
                'tax_rate' => max(0.0, $rate),
                'position' => $idx,
            ];
        }

        $user = $request->user();
        $payload = [
            'quote_id' => $quote->id,
            'currency' => $quote->currency,
            'status' => 'draft',
            'due_date' => $quote->due_date,
            'sequence_number' => $this->invoiceNumbering->nextSequence($user->account_id),
            'lines' => $lines,
        ];

        $invoice = $this->invoices->create(array_merge($payload, [
            'account_id' => $user->account_id,
            'team_id' => $user->team_id,
            'owner_id' => $user->id,
        ]));

        // Log + event
        \App\Models\AuditLog::create([
            'account_id' => $user->account_id,
            'team_id' => $user->team_id,
            'user_id' => $user->id,
            'action' => 'invoice.created_from_quote',
            'subject_type' => Invoice::class,
            'subject_id' => $invoice->id,
            'properties' => ['quote_id' => $quote->id, 'invoice_id' => $invoice->id],
        ]);
        event(new InvoiceCreatedFromQuote($invoice, $quote));

        // Ensure balance due = total_ttc for draft
        $invoice->balance_due = $invoice->total_ttc;
        $invoice->save();

        return ApiService::response(['message' => 'Invoice created from quote', 'data' => InvoiceResource::make($invoice->load(['owner:id,name','team:id,name','lines','quote.company:id,name','quote.contact:id,first_name,last_name']))->resolve()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes/{id}/accept",
     *   tags={"Quotes"},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Devis accepté")
     * )
     */
    public function accept(Quote $quote): JsonResponse
    {
        $this->authorize('update', $quote);
        $quote->status = 'accepted';
        $quote->save();

        if (config('quotes.mark_deal_won_on_accept', false) && $quote->deal) {
            $quote->deal->status = 'won';
            $quote->deal->save();
        }

        // Log acceptance
        $u = request()->user();
        \App\Models\AuditLog::create([
            'account_id' => $u->account_id,
            'team_id' => $u->team_id,
            'user_id' => $u->id,
            'action' => 'quote.accepted',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => [],
        ]);
        return ApiService::response(['message' => 'Quote accepted', 'data' => QuoteResource::make($quote)->resolve()]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/quotes/{id}/decline",
     *   tags={"Quotes"},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Devis refusé")
     * )
     */
    public function decline(Quote $quote): JsonResponse
    {
        $this->authorize('update', $quote);
        $quote->status = 'declined';
        $quote->save();
        $u = request()->user();
        \App\Models\AuditLog::create([
            'account_id' => $u->account_id,
            'team_id' => $u->team_id,
            'user_id' => $u->id,
            'action' => 'quote.declined',
            'subject_type' => Quote::class,
            'subject_id' => $quote->id,
            'properties' => [],
        ]);
        return ApiService::response(['message' => 'Quote declined', 'data' => QuoteResource::make($quote)->resolve()]);
    }
}
