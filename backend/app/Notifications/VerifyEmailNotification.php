<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends BaseVerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $verifyUrl = $this->verificationUrl($notifiable);
        $frontend = rtrim((string) (config('app.frontend_url') ?: config('app.url')), '/');
        $url = $frontend.'/verify-email?verify_url='.urlencode($verifyUrl);

        return (new MailMessage)
            ->subject(__('emails.verify.subject'))
            ->greeting(__('emails.verify.greeting', ['name' => $notifiable->name]))
            ->line(__('emails.verify.line1'))
            ->action(__('emails.verify.action'), $url)
            ->line(__('emails.verify.line2'));
    }
}
