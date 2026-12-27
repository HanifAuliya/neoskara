<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

final class PagePolicy extends AdminOnlyPolicy
{
    /** Beranda, header, dan footer selalu ada; yang bisa dihapus hanya halaman tambahan. */
    public function deletePage(User $user, Page $page): bool
    {
        return $user->isAdmin() && ! $page->isSpecial();
    }

    public function publish(User $user): bool
    {
        return $user->isAdmin();
    }
}
