<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** Data akun pembeli di CMS (menu Pelanggan): hanya dilihat admin, tidak diubah dari CMS. */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $customer): bool
    {
        return $user->isAdmin() && ! $customer->isAdmin();
    }
}
