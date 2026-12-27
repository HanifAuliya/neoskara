<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Double opt-in: alamat baru masuk daftar promo hanya setelah tautan ini diklik. */
final class NewsletterConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Subscriber $subscriber) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.newsletter_confirm.subject'));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.action',
            text: 'mail.action-text',
            with: [
                'preheader' => __('mail.newsletter_confirm.preheader'),
                'heading' => __('mail.newsletter_confirm.heading'),
                'lines' => [__('mail.newsletter_confirm.line')],
                'actionText' => __('mail.newsletter_confirm.action'),
                'actionUrl' => $this->subscriber->confirmUrl(),
                'footnote' => __('mail.newsletter_confirm.footnote'),
            ],
        );
    }
}
