<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PortalMagicLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $link, public readonly ?string $lang = null)
    {
    }

    public function build(): self
    {
        if ($this->lang) {
            $this->locale($this->lang);
        }

        return $this->subject(__('emails.portal.subject'))
            ->view('emails.portal-magic-link')
            ->with(['link' => $this->link]);
    }
}
