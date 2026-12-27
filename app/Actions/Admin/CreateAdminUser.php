<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\User;

final class CreateAdminUser
{
    /**
     * Membuat akun admin baru, atau menjadikan akun yang sudah ada sebagai admin
     * (password ikut diganti dengan yang baru dimasukkan).
     */
    public function handle(string $name, string $email, string $password): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = $password;
        $user->is_admin = true;
        $user->email_verified_at ??= now();
        $user->save();

        return $user;
    }
}
