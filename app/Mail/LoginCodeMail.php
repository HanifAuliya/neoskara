<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Kode masuk sekali pakai. Sengaja tidak lewat antrean: di hosting bersama antrean baru jalan
 * tiap menit lewat cron, sedangkan pembeli sedang menunggu kode di layar.
 */
final class LoginCodeMail extends Mailable
{
    public function __construct(
        #[\SensitiveParameter] public readonly string $code,
        public readonly int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.login_code.subject', ['code' => $this->code]));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.login-code',
            text: 'mail.login-code-text',
            with: [
                'preheader' => __('mail.login_code.preheader', ['minutes' => $this->minutes]),
                'heading' => __('mail.login_code.heading'),
                'line' => __('mail.login_code.line', ['minutes' => $this->minutes]),
                'code' => $this->code,
                'footnote' => __('mail.login_code.footnote'),
            ],
        );
    }
}
