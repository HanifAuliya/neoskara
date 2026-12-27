<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/** Email verifikasi akun dengan template brand; lewat antrean supaya SMTP lambat tidak menahan pendaftaran. */
final class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /**
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject(__('mail.verify.subject'))
            ->view(['mail.action', 'mail.action-text'], [
                'preheader' => __('mail.verify.preheader'),
                'heading' => __('mail.verify.heading'),
                'lines' => [__('mail.verify.line', ['minutes' => (int) config('auth.verification.expire', 60)])],
                'actionText' => __('mail.verify.action'),
                'actionUrl' => $url,
                'footnote' => __('mail.verify.footnote'),
            ]);
    }
}
