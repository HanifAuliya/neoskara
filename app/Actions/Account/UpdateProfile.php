<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Models\User;

final class UpdateProfile
{
    public function handle(User $user, string $name): void
    {
        $user->forceFill(['name' => trim($name)])->save();
        $user->subscriber()->update(['name' => trim($name)]);
    }
}
