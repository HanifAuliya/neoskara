<?php

declare(strict_types=1);

namespace App\Actions\Account\Passwordless;

use App\Actions\Newsletter\SubscribeNewCustomer;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Langkah akhir masuk tanpa kata sandi (kode email atau Google): emailnya sudah terbukti milik
 * pembeli, jadi akun baru dibuat terverifikasi dan akun lama yang belum terverifikasi ikut ditandai.
 * Akun baru otomatis masuk daftar email (pemberitahuannya tampil di bawah tombol masuk); akun lama
 * tidak diubah, jadi yang sudah berhenti berlangganan tidak pernah didaftarkan ulang.
 * Mengembalikan null untuk akun admin.
 */
final class LogInPasswordlessCustomer
{
    public function __construct(private readonly SubscribeNewCustomer $subscribeNewCustomer) {}

    public function handle(string $email, ?string $googleId, string $ip, ?string $name = null): ?User
    {
        $email = LoginCodeHasher::normalizeEmail($email);

        $existing = User::query()->where('email', $email)->first();
        if ($existing?->isAdmin()) {
            return null;
        }

        $isNew = $existing === null;

        $user = DB::transaction(function () use ($existing, $email, $googleId, $ip, $name): User {
            $user = $existing ?? new User([
                'name' => $this->nameFor($email, $name),
                'email' => $email,
            ]);

            if ($existing === null) {
                // Ditandai sebelum event Registered, supaya email verifikasi tidak ikut terkirim.
                $user->forceFill([
                    'email_verified_at' => now(),
                    'marketing_consent_at' => now(),
                    'marketing_consent_ip' => $ip,
                ]);
            }

            if ($googleId !== null && $user->google_id === null) {
                $user->google_id = $googleId;
            }

            $user->save();

            return $user;
        });

        if ($isNew) {
            event(new Registered($user));
            $this->subscribeNewCustomer->handle($user);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();

            // Akun /daftar yang belum sempat verifikasi masuk daftar email lewat AddConsentingCustomerToList.
            event(new Verified($user));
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
