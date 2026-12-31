<?php

declare(strict_types=1);

namespace App\Actions\Admin\TwoFactor;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Jalan terakhir kalau HP dan kode cadangan sama-sama hilang: dijalankan dari terminal server
 * (`php artisan neoskara:admin-2fa-reset`). Admin lalu masuk dengan password dan wajib memasang authenticator lagi.
 */
final class ResetTwoFactor
{
    public function handle(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
            'remember_token' => Str::random(60),
        ])->save();

        // Semua sesi akun ini diputus (driver session database, dipakai di server).
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
