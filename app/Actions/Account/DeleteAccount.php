<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

final class DeleteAccount
{
    /**
     * Hak hapus data (UU PDP): akun dan entri daftar emailnya dihapus permanen.
     * Akun admin tidak bisa dihapus dari halaman toko.
     */
    public function handle(User $user): void
    {
        if ($user->isAdmin()) {
            throw new LogicException('Akun admin tidak bisa dihapus dari halaman akun.');
        }

        // Keluar dulu: logout() menyimpan remember token baru, yang akan membuat ulang baris user kalau sudah terhapus.
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();

        DB::transaction(function () use ($user): void {
            $user->subscriber()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });
    }
}
