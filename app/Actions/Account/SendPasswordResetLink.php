<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SendPasswordResetLink
{
    public const int MAX_PER_IP = 5;

    public const int DECAY_SECONDS = 600;

    /**
     * Selalu berakhir dengan pesan yang sama, terdaftar atau tidak, supaya form ini tidak bisa
     * dipakai menebak email pelanggan. Akun admin tidak dilayani di sini (pakai neoskara:make-admin).
     */
    public function handle(string $email, string $ip): void
    {
        $key = 'password-reset:'.$ip;
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_IP)) {
            throw ValidationException::withMessages([
                'email' => __('store.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }
        RateLimiter::hit($key, self::DECAY_SECONDS);

        $email = Str::lower(trim($email));
        $isAdmin = User::query()->where('email', $email)->where('is_admin', true)->exists();

        if (! $isAdmin) {
            // Broker bawaan juga membatasi satu tautan per menit per akun.
            Password::broker()->sendResetLink(['email' => $email]);
        }
    }
}
