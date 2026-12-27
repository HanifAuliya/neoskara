<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EmailCampaign;
use App\Models\User;

final class EmailCampaignPolicy extends AdminOnlyPolicy
{
    public function view(User $user): bool
    {
        return $user->isAdmin();
    }

    public function send(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Hanya draf yang bisa dihapus; yang sudah dijadwalkan/terkirim jadi riwayat. */
    public function deleteCampaign(User $user, EmailCampaign $campaign): bool
    {
        return $user->isAdmin() && $campaign->status->isEditable();
    }
}
