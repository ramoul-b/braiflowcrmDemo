<?php

namespace App\Http\Controllers\Api\V1\It;

use App\Http\Controllers\Controller;
use App\Models\FpaDocument;
use App\Models\Invoice;
use App\Services\Api\ApiService;
use App\Services\Italy\FpaXmlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\Tag(name="IT FatturaPA", description="FatturaPA XML generation")
 */
class FpaController extends Controller
{
    /**
     * @OA\Post(
     *   path="/api/v1/it/fpa/invoices/{id}/xml",
     *   tags={"IT FatturaPA"},
     *   summary="Generate FatturaPA XML for an invoice",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=201, description="XML generated")
     * )
     */
    public function generate(Invoice $invoice, FpaXmlService $service): JsonResponse
    {
        $this->authorize('view', $invoice);
        $user = request()->user();

        $result = $service->generate($invoice);

        $doc = FpaDocument::query()->updateOrCreate(
            ['invoice_id' => $invoice->id],
            [
                'account_id' => $user->account_id,
                'xml_path' => $result['relative'],
                'status' => ($result['validation']['ok'] ?? true) ? 'generated' : 'invalid',
                'validation_ok' => (bool) ($result['validation']['ok'] ?? true),
                'validation_errors_json' => (array) ($result['validation']['errors'] ?? []),
            ]
        );

        return ApiService::response(['message' => 'FPA XML generated', 'data' => [
            'id' => $doc->id,
            'xml_path' => $doc->xml_path,
            'status' => $doc->status,
            'validation' => $result['validation'] ?? ['ok' => true, 'errors' => []],
        ]], 201);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/it/fpa/invoices/{id}/xml",
     *   tags={"IT FatturaPA"},
     *   summary="Get FatturaPA XML (raw)",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="XML returned")
     * )
     */
    public function get(Invoice $invoice, FpaXmlService $service)
    {
        $this->authorize('view', $invoice);
        $doc = FpaDocument::query()->where('invoice_id', $invoice->id)->first();
        if (! $doc || ! Storage::disk('local')->exists($doc->xml_path)) {
            // Auto-generate if missing, similar to PDF fallback logic
            $result = $service->generate($invoice);
            $doc = FpaDocument::query()->updateOrCreate(
                ['invoice_id' => $invoice->id],
                [
                    'account_id' => request()->user()?->account_id,
                    'xml_path' => $result['relative'],
                    'status' => ($result['validation']['ok'] ?? true) ? 'generated' : 'invalid',
                    'validation_ok' => (bool) ($result['validation']['ok'] ?? true),
                    'validation_errors_json' => (array) ($result['validation']['errors'] ?? []),
                ]
            );
        }
        $content = Storage::disk('local')->get($doc->xml_path);
        return response($content, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/it/fpa/invoices/{id}/xml/status",
     *   tags={"IT FatturaPA"},
     *   summary="Get FatturaPA document status and validation",
     *   security={{"BearerAuth":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="Status returned")
     * )
     */
    public function status(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);
        $doc = FpaDocument::query()->where('invoice_id', $invoice->id)->first();
        if (! $doc) {
            return ApiService::response(['message' => 'No document', 'data' => [
                'status' => 'missing', 'validation' => ['ok' => false, 'errors' => ['missing']]
            ]], 200);
        }
        return ApiService::response(['message' => 'OK', 'data' => [
            'status' => $doc->status,
            'validation' => [
                'ok' => (bool) $doc->validation_ok,
                'errors' => (array) ($doc->validation_errors_json ?? []),
            ],
            'xml_path' => $doc->xml_path,
        ]]);
    }
}
