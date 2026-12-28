<?php

declare(strict_types=1);

namespace App\Actions\Account\Passwordless;

use App\Actions\Newsletter\SubscribeCustomer;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Langkah akhir masuk tanpa kata sandi (kode email atau Google): emailnya sudah terbukti milik
 * pembeli, jadi akun baru dibuat terverifikasi dan akun lama yang belum terverifikasi ikut ditandai.
 * Persetujuan promo hanya ditambahkan bila dicentang; tidak dicentang tidak mencabut persetujuan lama.
 * Mengembalikan null untuk akun admin.
 */
final class LogInPasswordlessCustomer
{
    public function __construct(private readonly SubscribeCustomer $subscribeCustomer) {}

    public function handle(string $email, ?string $googleId, bool $marketingConsent, string $ip, ?string $name = null): ?User
    {
        $email = LoginCodeHasher::normalizeEmail($email);

        $existing = User::query()->where('email', $email)->first();
        if ($existing?->isAdmin()) {
            return null;
        }

        $isNew = $existing === null;

        $user = DB::transaction(function () use ($existing, $email, $googleId, $name): User {
            $user = $existing ?? new User([
                'name' => $this->nameFor($email, $name),
                'email' => $email,
            ]);

            if ($existing === null) {
                // Ditandai sebelum event Registered, supaya email verifikasi tidak ikut terkirim.
                $user->forceFill(['email_verified_at' => now()]);
            }

            if ($googleId !== null && $user->google_id === null) {
                $user->google_id = $googleId;
            }

            $user->save();

            return $user;
        });

        if ($isNew) {
            event(new Registered($user));
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();

            // Listener persetujuan promo saat daftar (AddConsentingCustomerToList) ikut berjalan.
            event(new Verified($user));
        }

        if ($marketingConsent) {
            $this->subscribeCustomer->handle($user->refresh(), $ip);
        }

        Auth::guard('web')->login($user, remember: true);
        session()->regenerate();

        return $user;
    }

    private function nameFor(string $email, ?string $name): string
    {
        $name = trim((string) $name);
        if ($name !== '') {
            return Str::limit($name, 120, '');
        }

        $local = Str::before($email, '@');

        return Str::limit(Str::title(trim((string) preg_replace('/[._\-+]+/', ' ', $local))), 120, '') ?: $local;
    }
}
