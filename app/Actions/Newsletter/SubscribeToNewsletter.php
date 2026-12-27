<?php

declare(strict_types=1);

namespace App\Actions\Newsletter;

use App\Enums\SubscriberSource;
use App\Enums\SubscriberStatus;
use App\Mail\NewsletterConfirmationMail;
use App\Models\Subscriber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran dari form newsletter (tanpa akun) atau ditambah admin: selalu double opt-in.
 * Hasilnya sengaja tidak dibedakan ke pengunjung (sudah terdaftar atau belum), supaya form
 * ini tidak membocorkan siapa saja yang ada di daftar.
 */
final class SubscribeToNewsletter
{
    public const int MAX_PER_IP = 5;

    public const int DECAY_SECONDS = 600;

    /** Jeda minimal antar-email konfirmasi ke alamat yang sama. */
    public const int RESEND_AFTER_MINUTES = 10;

    public function handle(string $email, ?string $name, ?string $ip, SubscriberSource $source = SubscriberSource::Newsletter): void
    {
        if ($ip !== null) {
            $key = 'newsletter:'.$ip;
            if (RateLimiter::tooManyAttempts($key, self::MAX_PER_IP)) {
                throw ValidationException::withMessages([
                    'email' => __('store.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
            RateLimiter::hit($key, self::DECAY_SECONDS);
        }

        $email = Str::lower(trim($email));

        $subscriber = DB::transaction(function () use ($email, $name, $ip, $source): ?Subscriber {
            $subscriber = Subscriber::query()->where('email', $email)->lockForUpdate()->first();

            if ($subscriber?->status === SubscriberStatus::Subscribed) {
                return null;
            }

            $recentlySent = $subscriber?->confirmation_sent_at?->gt(now()->subMinutes(self::RESEND_AFTER_MINUTES)) ?? false;
            if ($recentlySent && $subscriber->status === SubscriberStatus::Pending) {
                return null;
            }

            $subscriber ??= new Subscriber(['email' => $email, 'source' => $source]);
            $subscriber->fill([
                'name' => $name !== null && trim($name) !== '' ? trim($name) : $subscriber->name,
                'status' => SubscriberStatus::Pending,
                'consent_ip' => $ip,
                'confirmation_sent_at' => now(),
            ]);
            $subscriber->save();

            return $subscriber;
        });

        if ($subscriber !== null) {
            Mail::to($subscriber->email)->send(new NewsletterConfirmationMail($subscriber));
        }
    }
}
