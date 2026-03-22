<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class InvoicePdfMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice, public string $subjectText, public string $bodyText, public array $ccList = [])
    {
        //
    }

    public function build(): self
    {
        $locale = $this->invoice->account?->locale ?: config('app.locale');
        $this->locale($locale);

        $mail = $this->subject($this->subjectText)
            ->view('emails.invoice')
            ->with(['invoice' => $this->invoice, 'bodyText' => $this->bodyText]);

        if (! empty($this->ccList)) {
            $mail->cc($this->ccList);
        }

        if ($this->invoice->pdf_path) {
            $path = null;
            if (Storage::disk('local')->exists($this->invoice->pdf_path)) {
                $path = Storage::disk('local')->path($this->invoice->pdf_path);
            } elseif (Storage::disk('public')->exists($this->invoice->pdf_path)) {
                $path = Storage::disk('public')->path($this->invoice->pdf_path);
            }
            if ($path) {
                $mail->attach($path, ['as' => 'invoice-'.$this->invoice->sequence_number.'.pdf']);
            }
        }

        return $mail;
    }
}
