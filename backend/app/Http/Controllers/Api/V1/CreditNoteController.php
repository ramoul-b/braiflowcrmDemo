<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCreditNoteRequest;
use App\Http\Resources\CreditNoteResource;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Services\Api\ApiService;
use App\Services\CreditNoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\Tag(name="CreditNotes", description="Avoirs")
 */
class CreditNoteController extends Controller
{
    public function __construct(private readonly CreditNoteService $service)
    {
        // There is no dedicated policy; rely on invoices permissions
    }

    /**
     * @OA\Post(
     *   path="/api/v1/credit-notes",
     *   tags={"CreditNotes"},
     *   @OA\Response(response=201, description="Avoir créé")
     * )
     */
    public function store(StoreCreditNoteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $invoice = Invoice::query()->findOrFail($data['invoice_id']);
        $this->authorize('update', $invoice);

        if (empty($data['lines']) && empty($data['total'])) {
            return ApiService::response(['message' => 'Either lines or total is required'], 422);
        }

        $credit = $this->service->createCreditNote($invoice, $data);
        return ApiService::response(['message' => 'Credit note created', 'data' => CreditNoteResource::make($credit)->resolve()], 201);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/invoices/{id}/credit-notes",
     *   tags={"CreditNotes"},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=201, description="Avoir créé pour la facture")
     * )
     */
    public function storeForInvoice(Invoice $invoice, Request $request): JsonResponse
    {
        $this->authorize('update', $invoice);

        $payload = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
            'total' => ['nullable', 'numeric', 'min:0.01'],
            'lines' => ['nullable', 'array'],
            'lines.*.description' => ['required_with:lines', 'string'],
            'lines.*.qty' => ['required_with:lines', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['required_with:lines', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.position' => ['nullable', 'integer', 'min:0'],
        ]);
        if (empty($payload['lines']) && empty($payload['total'])) {
            return ApiService::response(['message' => 'Either lines or total is required'], 422);
        }
        $payload['invoice_id'] = $invoice->id;
        $credit = $this->service->createCreditNote($invoice, $payload);
        return ApiService::response(['message' => 'Credit note created', 'data' => CreditNoteResource::make($credit)->resolve()], 201);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/credit-notes/{id}/pdf",
     *   tags={"CreditNotes"},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="PDF généré")
     * )
     */
    public function pdf(CreditNote $credit)
    {
        $invoice = $credit->invoice;
        $this->authorize('view', $invoice);

        // Ensure exists
        if (! $credit->pdf_path || ! Storage::disk('public')->exists($credit->pdf_path)) {
            $this->service->generatePdf($credit);
            $credit->refresh();
        }

        $fullPath = Storage::disk('public')->path($credit->pdf_path);
        $filename = 'credit-note-' . ($credit->number ?: $credit->id) . '.pdf';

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

        // JSON fallback (path + resource)
        return ApiService::response(['message' => 'Credit note PDF generated', 'data' => [
            'path' => $fullPath,
            'filename' => $filename,
            'credit_note' => CreditNoteResource::make($credit->fresh('lines'))->resolve(),
        ]]);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/credit-notes/{id}/pdf",
     *   tags={"CreditNotes"},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="PDF généré (compatibilité tests)")
     * )
     */
    public function pdfPost(CreditNote $credit): JsonResponse
    {
        return $this->pdf($credit);
    }
}
