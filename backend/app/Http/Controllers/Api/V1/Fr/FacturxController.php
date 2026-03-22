<?php

namespace App\Http\Controllers\Api\V1\Fr;

use App\Http\Controllers\Controller;
use App\Models\FrxDocument;
use App\Models\Invoice;
use App\Services\Api\ApiService;
use App\Services\France\FacturxService;
use App\Services\France\FacturxPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class FacturxController extends Controller
{
    public function generate(Invoice $invoice, FacturxService $service): JsonResponse
    {
        $this->authorize('view', $invoice);
        $user = request()->user();

        $result = $service->generate($invoice);

        $doc = FrxDocument::query()->updateOrCreate(
            ['invoice_id' => $invoice->id],
            [
                'account_id' => $user->account_id,
                'xml_path' => $result['relative'],
                'status' => ($result['validation']['ok'] ?? true) ? 'generated' : 'invalid',
                'validation_ok' => (bool) ($result['validation']['ok'] ?? true),
                'validation_errors_json' => (array) ($result['validation']['errors'] ?? []),
            ]
        );

        return ApiService::response(['message' => 'Factur-X generated', 'data' => [
            'id' => $doc->id,
            'xml_path' => $doc->xml_path,
            'status' => $doc->status,
            'validation' => $result['validation'] ?? ['ok' => true, 'errors' => []],
        ]], 201);
    }

    public function get(Invoice $invoice)
    {
        $this->authorize('view', $invoice);
        $doc = FrxDocument::query()->where('invoice_id', $invoice->id)->first();
        if (! $doc || ! Storage::disk('local')->exists($doc->xml_path)) {
            // Auto-generate if missing
            $service = app(FacturxService::class);
            $result = $service->generate($invoice);
            $doc = FrxDocument::query()->updateOrCreate(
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

    public function status(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);
        $doc = FrxDocument::query()->where('invoice_id', $invoice->id)->first();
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

    public function pdf(Invoice $invoice, FacturxPdfService $pdf): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorize('view', $invoice);

        $path = $pdf->generatePdf($invoice);
        $full = Storage::disk('local')->path($path);
        $filename = 'facturx-'.$invoice->id.'.pdf';

        return response()->stream(function () use ($full): void {
            $fh = fopen($full, 'rb');
            if ($fh) { fpassthru($fh); fclose($fh); }
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
