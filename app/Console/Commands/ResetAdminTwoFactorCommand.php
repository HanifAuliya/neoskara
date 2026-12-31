<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Admin\TwoFactor\ResetTwoFactor;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Pemulihan terakhir: hanya bisa dijalankan orang yang punya akses SSH ke server.
 */
#[Signature('neoskara:admin-2fa-reset {email : Email akun admin} {--force : Lewati konfirmasi}')]
#[Description('Hapus authenticator & kode cadangan admin (HP hilang); admin wajib memasang ulang saat login berikutnya')]
final class ResetAdminTwoFactorCommand extends Command
{
    public function handle(ResetTwoFactor $reset): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->where('is_admin', true)->first();

        if ($user === null) {
            $this->error("Tidak ada akun admin dengan email {$email}.");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Reset 2FA untuk {$user->email}? Semua sesi akun ini akan diputus.")) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $reset->handle($user);

        $this->info("2FA {$user->email} direset. Masuk dengan password di ".route('admin.login').' lalu pasang authenticator lagi.');

        return self::SUCCESS;
    }
}
