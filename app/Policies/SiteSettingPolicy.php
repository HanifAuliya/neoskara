<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class SiteSettingPolicy extends AdminOnlyPolicy
{
    public function publish(User $user): bool
    {
        return $user->isAdmin();
    }
}
