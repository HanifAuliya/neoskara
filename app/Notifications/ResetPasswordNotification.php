<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

final class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    /**
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);
        $broker = (string) config('auth.defaults.passwords');

        return (new MailMessage)
            ->subject(__('mail.reset.subject'))
            ->view(['mail.action', 'mail.action-text'], [
                'preheader' => __('mail.reset.preheader'),
                'heading' => __('mail.reset.heading'),
                'lines' => [__('mail.reset.line', ['minutes' => (int) config("auth.passwords.{$broker}.expire", 60)])],
                'actionText' => __('mail.reset.action'),
                'actionUrl' => $url,
                'footnote' => __('mail.reset.footnote'),
            ]);
    }
}
