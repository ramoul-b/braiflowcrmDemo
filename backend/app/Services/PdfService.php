<?php

namespace App\Services;

use App\Models\Quote;
use App\Models\Invoice;
use App\Models\CreditNote;
use App\Models\Account;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

class PdfService
{
    /**
     * Build the PDF styling configuration by merging defaults with account-level overrides.
     *
     * @return array
     */
    private function buildPdfSettings(?Account $account): array
    {
        $defaults = config('quotes.pdf_defaults', []);
        $overrides = [];
        if ($account && is_array($account->pdf_quote_settings)) {
            $overrides = $account->pdf_quote_settings;
        }
        if ($account) {
            $overrides['colors'] ??= [];
            if (!empty($account->primary_color) && empty($overrides['colors']['primary'])) {
                $overrides['colors']['primary'] = $account->primary_color;
            }
            if (!empty($account->secondary_color) && empty($overrides['colors']['secondary'])) {
                $overrides['colors']['secondary'] = $account->secondary_color;
            }
        }

        return array_replace_recursive($defaults, $overrides);
    }

    /**
     * Build base view data (quote + account + logo + styling config) for quote PDFs.
     *
     * @return array{quote:Quote,account:?Account,logoUrl:?string,pdf:array}
     */
    public function buildQuoteViewData(Quote $quote): array
    {
        $quote->load(['company', 'contact', 'lines.product', 'lines.tax']);

        $account = Account::query()->find($quote->account_id);
        $logoUrl = $account && $account->logo_path ? Storage::disk('public')->url($account->logo_path) : null;
        $pdf = $this->buildPdfSettings($account);

        return [
            'quote' => $quote,
            'account' => $account,
            'logoUrl' => $logoUrl,
            'pdf' => $pdf,
        ];
    }

    /**
     * Build base view data (invoice + account + logo + styling config) for invoice PDFs.
     *
     * @return array{invoice:Invoice,account:?Account,logoUrl:?string,pdf:array}
     */
    public function buildInvoiceViewData(Invoice $invoice): array
    {
        $invoice->load(['lines', 'company', 'contact', 'quote.company', 'quote.contact']);

        $account = Account::query()->find($invoice->account_id);
        $logoUrl = $account && $account->logo_path ? Storage::disk('public')->url($account->logo_path) : null;
        $pdf = $this->buildPdfSettings($account);

        return [
            'invoice' => $invoice,
            'account' => $account,
            'logoUrl' => $logoUrl,
            'pdf' => $pdf,
        ];
    }

    /**
     * Build base view data (credit note + account + logo + styling config) for credit note PDFs.
     *
     * @return array{credit:CreditNote,account:?Account,logoUrl:?string,pdf:array}
     */
    public function buildCreditNoteViewData(CreditNote $credit): array
    {
        $credit->load(['invoice.company', 'invoice.contact', 'invoice.quote.company', 'invoice.quote.contact', 'lines']);

        $account = Account::query()->find($credit->account_id);
        $logoUrl = $account && $account->logo_path ? Storage::disk('public')->url($account->logo_path) : null;
        $pdf = $this->buildPdfSettings($account);

        return [
            'credit' => $credit,
            'account' => $account,
            'logoUrl' => $logoUrl,
            'pdf' => $pdf,
        ];
    }

    /**
     * Render a Blade template to a PDF-like file and return storage path + url.
     * Note: In production, replace stub with barryvdh/laravel-dompdf.
     *
     * @return array{path:string,url:string}
     */
    public function renderQuote(Quote $quote): array
    {
        $viewData = $this->buildQuoteViewData($quote);
        $html = View::make('pdf.quote', $viewData)->render();

        $filename = ($quote->number ?: $quote->id) . '.pdf';
        $path = 'quotes/' . $filename;

        // If Dompdf is available, generate a real PDF; otherwise fallback to HTML stub saved as .pdf
        if (class_exists(\Dompdf\Dompdf::class)) {
            $options = new \Dompdf\Options();
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $pdfBinary = $dompdf->output();
            Storage::disk('public')->put($path, $pdfBinary, 'public');
        } else {
            // Stub fallback: store HTML content in a .pdf file for now (ensure public visibility)
            Storage::disk('public')->put($path, $html, 'public');
        }

        $fullPath = Storage::disk('public')->path($path);
        $url = Storage::disk('public')->url($path);

        $quote->pdf_path = $path;
        $quote->save();

        return ['path' => $fullPath, 'url' => $url];
    }

    /**
     * Render an Invoice to a PDF-like file stored on local disk.
     * Stored in storage/app/invoices/pdf.
     *
     * @return array{path:string}
     */
    public function renderInvoice(Invoice $invoice): array
    {
        $viewData = $this->buildInvoiceViewData($invoice);
        $html = View::make('pdf.invoice', $viewData)->render();

        $filename = ($invoice->sequence_number ?: $invoice->id) . '.pdf';
        $path = 'invoices/pdf/' . $filename;

        if (class_exists(\Dompdf\Dompdf::class)) {
            $options = new \Dompdf\Options();
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $pdfBinary = $dompdf->output();
            Storage::disk('local')->put($path, $pdfBinary);
        } else {
            Storage::disk('local')->put($path, $html);
        }

        $fullPath = Storage::disk('local')->path($path);

        $invoice->pdf_path = $path;
        $invoice->save();

        return ['path' => $fullPath];
    }

    /**
     * Render a Credit Note to a PDF-like file stored on local disk.
     * Stored in storage/app/credit-notes/pdf.
     *
     * @return array{path:string}
     */
    public function renderCreditNote(CreditNote $credit): array
    {
        $viewData = $this->buildCreditNoteViewData($credit);
        $html = View::make('pdf.credit-note', $viewData)->render();

        $filename = ($credit->number ?: $credit->id) . '.pdf';
        $path = 'credit-notes/pdf/' . $filename;

        if (class_exists(\Dompdf\Dompdf::class)) {
            $options = new \Dompdf\Options();
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $pdfBinary = $dompdf->output();
            \Storage::disk('public')->put($path, $pdfBinary, 'public');
        } else {
            \Storage::disk('public')->put($path, $html, 'public');
        }

        $fullPath = \Storage::disk('public')->path($path);
        $url = \Storage::disk('public')->url($path);

        $credit->pdf_path = $path;
        $credit->save();

        return ['path' => $fullPath, 'url' => $url];
    }
}
