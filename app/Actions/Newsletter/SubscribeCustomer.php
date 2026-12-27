<?php

declare(strict_types=1);

namespace App\Actions\Newsletter;

use App\Enums\SubscriberSource;
use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pelanggan dengan email terverifikasi yang mencentang persetujuan promo (saat daftar atau dari
 * halaman akun) langsung masuk daftar: verifikasi email sudah membuktikan alamatnya miliknya.
 * Entri newsletter lama dengan email yang sama dipakai ulang dan dihubungkan ke akun.
 */
final class SubscribeCustomer
{
    public function handle(User $user, ?string $ip = null): ?Subscriber
    {
        if (! $user->hasVerifiedEmail()) {
            return null;
        }

        return DB::transaction(function () use ($user, $ip): Subscriber {
            $consentAt = $user->marketing_consent_at ?? now();
            $consentIp = $user->marketing_consent_ip ?? $ip;

            if ($user->marketing_consent_at === null) {
                $user->forceFill(['marketing_consent_at' => $consentAt, 'marketing_consent_ip' => $consentIp])->save();
            }

            $subscriber = Subscriber::query()->where('user_id', $user->id)->lockForUpdate()->first()
                ?? Subscriber::query()->where('email', $user->email)->lockForUpdate()->first()
                ?? new Subscriber(['email' => $user->email, 'source' => SubscriberSource::Register]);

            $subscriber->forceFill([
                'user_id' => $user->id,
                'name' => $user->name,
                'status' => SubscriberStatus::Subscribed,
                'consent_at' => $consentAt,
                'consent_ip' => $consentIp,
                'confirmed_at' => $subscriber->confirmed_at ?? now(),
                'unsubscribed_at' => null,
            ])->save();

            return $subscriber;
        });
    }
}
