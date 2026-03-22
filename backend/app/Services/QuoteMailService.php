<?php

namespace App\Services;

use App\Models\Quote;
use App\Mail\QuotePdfMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Lang;

class QuoteMailService
{
    /**
     * Queue an email with the Quote PDF attached.
     *
     * @param array{to:string|array,cc?:string|array,subject:string,body:string} $payload
     */
    public function queueSend(Quote $quote, array $payload): void
    {
        $locale = $quote->account?->locale ?: config('app.locale');
        $subject = $payload['subject'] ?? Lang::get('emails.quote.subject', [
            'number' => $quote->number ?: $quote->id,
        ], $locale);
        $body = $payload['body'] ?? Lang::get('emails.quote.body', [
            'number' => $quote->number ?: $quote->id,
        ], $locale);
        $mailable = new QuotePdfMail($quote, $subject, $body, (array)($payload['cc'] ?? []));
        Mail::to($payload['to'])->locale($locale)->queue($mailable);
    }
}
