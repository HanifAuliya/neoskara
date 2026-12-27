<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Selama baru ada satu peran, setiap aksi CMS hanya untuk admin.
 * Kalau nanti ada peran lain (mis. staf gudang), turunkan aturannya di policy masing-masing.
 */
abstract class AdminOnlyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user): bool
    {
        return $user->isAdmin();
    }
}
