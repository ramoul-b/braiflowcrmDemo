<?php

namespace App\Services\France;

use App\Models\Invoice;
use Illuminate\Support\Facades\Storage;

class FacturxPdfService
{
    public function __construct(private readonly FacturxService $fx) {}

    /**
     * Generate a minimal PDF containing a reference to the Factur-X XML.
     * Note: This is a placeholder and not a fully compliant PDF/A-3. It can be upgraded later to embed the XML.
     * Returns the relative storage path to the generated PDF.
     */
    public function generatePdf(Invoice $invoice): string
    {
        // Ensure XML exists
        $xml = app(FacturxService::class)->generate($invoice);

        $dir = 'fr/facturx/pdf';
        $path = $dir.'/FACTURX-'.$invoice->id.'.pdf';

        // Try PDF/A-3 if enabled and TCPDF available
        if (config('france.facturx.pdfa_enabled') && class_exists('TCPDF')) {
            try {
                $this->generatePdfTcpdf($invoice, $xml['relative'], $path);
                return $path;
            } catch (\Throwable $e) {
                report($e);
                // fallback
            }
        }

        Storage::disk('local')->put($path, $this->renderSimplePdf($invoice, $xml['relative']));
        return $path;
    }

    private function renderSimplePdf(Invoice $invoice, string $xmlRelativePath): string
    {
        // Very small PDF with one page and some text lines
        $lines = [
            'Factur-X (placeholder PDF)',
            'Invoice: '.((string) ($invoice->sequence_number ?? $invoice->id)),
            'XML path: '.$xmlRelativePath,
            'Profile: MINIMUM',
        ];

        $contentStream = "BT /F1 12 Tf 72 720 Td (". $this->escape(implode('  ', $lines)) . ") Tj ET";
        $objects = [];
        $offsets = [];

        $add = function (string $obj) use (&$objects) { $objects[] = $obj; };

        // 1: Catalog
        $add("1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n");
        // 2: Pages
        $add("2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n");
        // 3: Page
        $add("3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>endobj\n");
        // 4: Contents
        $stream = "4 0 obj<< /Length ".strlen($contentStream)." >>stream\n$contentStream\nendstream endobj\n";
        $add($stream);
        // 5: Font
        $add("5 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj\n");

        $pdf = "%PDF-1.4\n";
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer<< /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n$xrefPos\n%%EOF";
        return $pdf;
    }

    private function escape(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
    }

    private function generatePdfTcpdf(Invoice $invoice, string $xmlRelativePath, string $pdfRelativePath): void
    {
        // Minimal TCPDF generation with file attachment; not a certified PDF/A-3, but closer
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        if (method_exists($pdf, 'setPrintHeader')) $pdf->setPrintHeader(false);
        if (method_exists($pdf, 'setPrintFooter')) $pdf->setPrintFooter(false);
        if (method_exists($pdf, 'SetMargins')) $pdf->SetMargins(15, 15, 15);
        if (method_exists($pdf, 'SetCreator')) $pdf->SetCreator(config('app.name', 'CRM'));
        if (method_exists($pdf, 'SetAuthor')) $pdf->SetAuthor(config('app.name', 'CRM'));
        if (method_exists($pdf, 'SetTitle')) $pdf->SetTitle('Factur-X '.$invoice->id);
        if (method_exists($pdf, 'SetSubject')) $pdf->SetSubject('Factur-X invoice');
        if (method_exists($pdf, 'setPDFVersion')) $pdf->setPDFVersion('1.7');

        $pdf->AddPage();
        $pdf->SetFont('helvetica', '', 11);
        $txt = 'Factur-X invoice '.((string) ($invoice->sequence_number ?? $invoice->id))."\nXML attached.";
        if (method_exists($pdf, 'MultiCell')) $pdf->MultiCell(0, 6, $txt);

        // Attach XML via FileAttachment annotation (fallback approach)
        $xmlFull = Storage::disk('local')->path($xmlRelativePath);
        if (method_exists($pdf, 'Annotation')) {
            // Add a small paperclip icon area top-right
            $pdf->Annotation(190, 15, 5, 5, 'Factur-X XML', [
                'Subtype' => 'FileAttachment',
                'FS' => '@'.$xmlFull,
                'T' => 'facturx.xml',
            ]);
        }

        // Save to storage
        $pdfFull = Storage::disk('local')->path($pdfRelativePath);
        @mkdir(dirname($pdfFull), 0777, true);
        $pdf->Output($pdfFull, 'F');
    }
}
