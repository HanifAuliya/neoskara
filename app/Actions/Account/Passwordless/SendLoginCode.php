<?php

declare(strict_types=1);

namespace App\Actions\Account\Passwordless;

use App\Mail\LoginCodeMail;
use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Mengirim kode masuk 6 angka. Jawabannya sama untuk email yang sudah atau belum punya akun, supaya
 * halaman ini tidak bisa dipakai untuk menebak siapa saja pelanggan toko. Akun admin tidak dikirimi
 * kode (admin masuk lewat /admin/login), tapi jawabannya tetap sama.
 */
final class SendLoginCode
{
    public const int DECAY_SECONDS = 600;

    public function handle(string $email, bool $marketingConsent, string $ip): void
    {
        $email = LoginCodeHasher::normalizeEmail($email);

        $limits = [
            'login-code-send:'.hash('sha256', $email) => (int) config('auth.login_code.send_per_email'),
            'login-code-send-ip:'.$ip => (int) config('auth.login_code.send_per_ip'),
        ];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'email' => __('store.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
        }

        if (User::query()->where('email', $email)->where('is_admin', true)->exists()) {
            return;
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        $minutes = (int) config('auth.login_code.expire_minutes');

        DB::transaction(function () use ($email, $code, $minutes, $marketingConsent, $ip): void {
            // Kode lama tidak berlaku lagi begitu kode baru diminta.
            LoginCode::query()->where('email', $email)->delete();

            LoginCode::query()->create([
                'email' => $email,
                'code_hash' => LoginCodeHasher::hash($email, $code),
                'attempts' => 0,
                'marketing_consent' => $marketingConsent,
                'consent_ip' => $marketingConsent ? $ip : null,
                'expires_at' => now()->addMinutes($minutes),
            ]);
        });

        try {
            Mail::to($email)->send(new LoginCodeMail($code, $minutes));
        } catch (Throwable $e) {
            Log::error('Gagal mengirim kode masuk.', ['exception' => $e->getMessage()]);

            throw ValidationException::withMessages(['email' => __('store.auth.code_send_failed')]);
        }
    }
}
