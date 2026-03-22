<?php

namespace App\Mail;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class QuotePdfMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Quote $quote, public string $subjectText, public string $bodyText, public array $ccList = [])
    {
        //
    }

    public function build(): self
    {
        $locale = $this->quote->account?->locale ?: config('app.locale');
        $this->locale($locale);

        $mail = $this->subject($this->subjectText)
            ->view('emails.quote')
            ->with(['quote' => $this->quote, 'bodyText' => $this->bodyText]);

        if (! empty($this->ccList)) {
            $mail->cc($this->ccList);
        }

        if ($this->quote->pdf_path) {
            $path = Storage::disk('public')->path($this->quote->pdf_path);
            $mail->attach($path, ['as' => ($this->quote->number ?: $this->quote->id) . '.pdf']);
        }

        return $mail;
    }
}
