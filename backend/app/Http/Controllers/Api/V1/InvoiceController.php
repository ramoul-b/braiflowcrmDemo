<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Jobs\GenerateInvoicePdf;
use App\Models\Invoice;
use App\Services\Api\ApiService;
use App\Services\InvoiceMailService;
use App\Services\InvoiceNumberingService;
use App\Services\InvoiceService;
use App\Services\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\Tag(name="Invoices", description="Factures")
 */
class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $service,
        private readonly InvoiceNumberingService $numbering,
        private readonly PdfService $pdf,
        private readonly InvoiceMailService $mailer,
    ) {
        $this->authorizeResource(Invoice::class, 'invoice');
    }

    /**
     * @OA\Get(
     *   path="/api/v1/invoices",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="q", in="query", required=false, description="Recherche sur numéro séquence", @OA\Schema(type="string")),
     *   @OA\Parameter(name="owner_id", in="query", required=false, @OA\Schema(type="integer")),
     *   @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string")),
     *   @OA\Parameter(name="sort", in="query", required=false, description="Tri: created_at|sequence_number|total_ttc, préfixer par - pour desc", @OA\Schema(type="string")),
     *   @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=20)),
     *   @OA\Response(response=200, description="List of invoices (paginated)",
     *     @OA\JsonContent(
     *       @OA\Property(property="message", type="string"),
     *       @OA\Property(property="data", type="object")
     *     )
     *   )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Invoice::query()->with([
            'owner:id,name', 'team:id,name',
            'company:id,name', 'contact:id,first_name,last_name',
            'quote.company:id,name', 'quote.contact:id,first_name,last_name',
        ]);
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
            if (is_numeric($search)) {
                $query->where('sequence_number', (int) $search);
            } else {
                $query->where('status', 'like', "%{$search}%");
            }
        }

        $sort = (string) $request->query('sort', '-created_at');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');
        $allowed = ['created_at', 'sequence_number', 'total_ttc'];
        if (! in_array($column, $allowed, true)) {
            $column = 'created_at';
            $direction = 'desc';
        }
        $perPage = max(1, min((int) $request->query('per_page', 20), 100));

        $invoices = $query->orderBy($column, $direction)->paginate($perPage);
        $payload = InvoiceResource::collection($invoices)->response()->getData(true);
        return ApiService::response(['message' => 'Invoices retrieved successfully', 'data' => $payload]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/invoices",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Response(response=201, description="Invoice created",
     *     @OA\JsonContent(
     *       @OA\Property(property="message", type="string"),
     *       @OA\Property(property="data", type="object")
     *     )
     *   )
     * )
     */
    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $data['account_id'] = $user->account_id;
        $data['team_id'] = $user->team_id;
        $data['owner_id'] = $user->id;
        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }
        $data['status'] = $data['status'] ?? 'draft';

        if (empty($data['sequence_number'])) {
            $data['sequence_number'] = $this->numbering->nextSequence($data['account_id']);
        }

        $invoice = $this->service->create($data);

        return ApiService::response(['message' => 'Invoice created', 'data' => InvoiceResource::make($invoice->load(['lines','company:id,name','contact:id,first_name,last_name']))->resolve()], 201);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/invoices/{id}",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Invoice retrieved",
     *     @OA\JsonContent(
     *       @OA\Property(property="message", type="string"),
     *       @OA\Property(property="data", type="object")
     *     )
     *   )
     * )
     */
    public function show(Invoice $invoice): JsonResponse
    {
        return ApiService::response(['message' => 'Invoice retrieved', 'data' => InvoiceResource::make($invoice->load([
            'owner:id,name', 'team:id,name', 'lines', 'payments', 'creditNotes',
            'company:id,name', 'contact:id,first_name,last_name',
            'quote.company:id,name', 'quote.contact:id,first_name,last_name',
        ]))->resolve()]);
    }

    /**
     * @OA\Patch(
     *   path="/api/v1/invoices/{id}",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Invoice updated",
     *     @OA\JsonContent(
     *       @OA\Property(property="message", type="string"),
     *       @OA\Property(property="data", type="object")
     *     )
     *   )
     * )
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        $data = $request->validated();
        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }
        $invoice = $this->service->update($invoice, $data);
        return ApiService::response(['message' => 'Invoice updated', 'data' => InvoiceResource::make($invoice)->resolve()]);
    }

    /**
     * @OA\Delete(
     *   path="/api/v1/invoices/{id}",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=204, description="No Content")
     * )
     */
    public function destroy(Invoice $invoice): \Illuminate\Http\Response
    {
        $invoice->delete();
        return response()->noContent();
    }

    /**
     * @OA\Get(
     *   path="/api/v1/invoices/{id}/public-link",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Lien public généré")
     * )
     */
    public function publicLink(\Illuminate\Http\Request $request, Invoice $invoice, \App\Services\InvoicePublicLinkService $links): JsonResponse
    {
        $this->authorize('update', $invoice);
        $this->authorize('send', $invoice);
        $token = $links->generate($invoice);
        $ttl = (int) config('invoices.public_token_ttl', 7 * 24 * 60 * 60);
        $expiresAt = now()->addSeconds(max(60, $ttl))->toISOString();
        $url = url('/api/v1/public/invoices/'.$token);
        return ApiService::response(['message' => 'Public link generated', 'data' => [
            'token' => $token,
            'url' => $url,
            'expires_at' => $expiresAt,
        ]]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/invoices/{id}/pdf",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Invoice PDF generation queued",
     *     @OA\JsonContent(
     *       @OA\Property(property="message", type="string"),
     *       @OA\Property(property="data", type="object")
     *     )
     *   )
     * )
     */
    public function pdf(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('update', $invoice);
        $this->authorize('export', $invoice);
        GenerateInvoicePdf::dispatch($invoice->id);
        return ApiService::response(['message' => 'Invoice PDF generation queued', 'data' => ['invoice_id' => $invoice->id]]);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/invoices/{id}/pdf",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="download", in="query", required=false, description="Forcer le téléchargement (attachment)", @OA\Schema(type="boolean")),
     *   @OA\Response(response=200, description="Invoice PDF fetched or generated")
     * )
     */
    public function pdfGet(\Illuminate\Http\Request $request, Invoice $invoice)
    {
        // Fine-grained permission for export + view authorization
        $this->authorize('view', $invoice);
        $this->authorize('export', $invoice);

        // Generate if missing
        $disk = null;
        if ($invoice->pdf_path) {
            if (Storage::disk('local')->exists($invoice->pdf_path)) {
                $disk = 'local';
            } elseif (Storage::disk('public')->exists($invoice->pdf_path)) {
                $disk = 'public';
            }
        }
        if (! $disk) {
            $this->pdf->renderInvoice($invoice);
            $invoice->refresh();
            $disk = Storage::disk('local')->exists($invoice->pdf_path) ? 'local' : (Storage::disk('public')->exists($invoice->pdf_path) ? 'public' : 'local');
        }

        $fullPath = Storage::disk($disk)->path($invoice->pdf_path);
        $filename = 'invoice-' . ($invoice->sequence_number ?: $invoice->id) . '.pdf';

        $accept = (string) $request->header('accept', '');
        $forceDownload = filter_var($request->query('download'), FILTER_VALIDATE_BOOLEAN);
        $wantsPdf = str_contains($accept, 'application/pdf') || $forceDownload;

        if ($wantsPdf) {
            $disposition = $forceDownload ? 'attachment' : 'inline';
            return response()->file($fullPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            ]);
        }

        // JSON fallback with metadata
        return ApiService::response([
            'message' => 'Invoice PDF available',
            'data' => [
                'path' => $fullPath,
                'filename' => $filename,
                'invoice' => InvoiceResource::make($invoice->loadMissing(['lines']))->resolve(),
            ],
        ]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/invoices/{id}/send",
     *   tags={"Invoices"},
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Invoice queued for sending",
     *     @OA\JsonContent(
     *       @OA\Property(property="message", type="string"),
     *       @OA\Property(property="data", type="object")
     *     )
     *   )
     * )
     */
    public function send(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('update', $invoice);
        $this->authorize('send', $invoice);
        $payload = $request->validate([
            'to' => ['required'],
            'cc' => ['nullable'],
            'subject' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
        ]);

        if (! $invoice->pdf_path) {
            // Ensure attachment available for the mail
            $this->pdf->renderInvoice($invoice);
            $invoice->refresh();
        }

        $this->mailer->queueSend($invoice, $payload);

        // Mark as sent
        $invoice->status = 'sent';
        $invoice->save();

        return ApiService::response(['message' => 'Invoice queued for sending']);
    }
}
