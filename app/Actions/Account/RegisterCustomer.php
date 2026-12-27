<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RegisterCustomer
{
    public const int MAX_PER_IP = 5;

    public const int DECAY_SECONDS = 600;

    /**
     * Persetujuan email promo hanya dicatat di akun (waktu + IP). Alamatnya baru masuk daftar email
     * setelah email terverifikasi (lihat AddConsentingCustomerToList), jadi email orang lain yang
     * didaftarkan tanpa izin tidak pernah dikirimi promo.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function handle(array $data, bool $marketingConsent, string $ip): User
    {
        $key = 'register:'.$ip;
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_IP)) {
            throw ValidationException::withMessages([
                'email' => __('store.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $user = DB::transaction(function () use ($data, $marketingConsent, $ip): User {
            $user = new User([
                'name' => trim($data['name']),
                'email' => Str::lower(trim($data['email'])),
                'password' => $data['password'],
            ]);

            if ($marketingConsent) {
                $user->marketing_consent_at = now();
                $user->marketing_consent_ip = $ip;
            }

            $user->save();

            return $user;
        });

        // Listener bawaan Laravel mengirim email verifikasi (MustVerifyEmail).
        event(new Registered($user));

        Auth::guard('web')->login($user);
        session()->regenerate();

        return $user;
    }
}
