<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\PdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateInvoicePdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $invoiceId)
    {
        //
    }

    public function handle(PdfService $pdf): void
    {
        $invoice = Invoice::query()->find($this->invoiceId);
        if ($invoice) {
            $pdf->renderInvoice($invoice);
        }
    }
}

