<?php

namespace App\Services;

use App\Mail\InvoicePdfMail;
use App\Models\Invoice;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Lang;

class InvoiceMailService
{
    /**
     * Queue an email with the Invoice PDF attached.
     *
     * @param array{to:string|array,cc?:string|array,subject?:string,body?:string} $payload
     */
    public function queueSend(Invoice $invoice, array $payload): void
    {
        $locale = $invoice->account?->locale ?: config('app.locale');
        $subject = $payload['subject'] ?? Lang::get('emails.invoice.subject', [
            'number' => $invoice->sequence_number,
        ], $locale);
        $body = $payload['body'] ?? Lang::get('emails.invoice.body', [
            'number' => $invoice->sequence_number,
        ], $locale);
        $cc = (array) ($payload['cc'] ?? []);

        $mailable = new InvoicePdfMail($invoice, $subject, $body, $cc);
        Mail::to($payload['to'])->locale($locale)->queue($mailable);
    }
}
