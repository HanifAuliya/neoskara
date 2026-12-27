<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

final class ChangePassword
{
    /** Password lama sudah dicek validasi `current_password`. Sesi di perangkat lain ikut keluar. */
    public function handle(User $user, #[\SensitiveParameter] string $newPassword): void
    {
        $user->forceFill([
            'password' => $newPassword,
            'remember_token' => Str::random(60),
        ])->save();

        Auth::guard('web')->logoutOtherDevices($newPassword);
        session()->regenerate();
    }
}
