<?php

declare(strict_types=1);

namespace App\Actions\Admin\Campaigns;

use App\Models\EmailCampaign;
use App\Support\PublicImage;
use LogicException;

final class DeleteCampaign
{
    /** Kampanye yang sudah terkirim tetap disimpan sebagai riwayat. */
    public function handle(EmailCampaign $campaign): void
    {
        if (! $campaign->status->isEditable()) {
            throw new LogicException('Hanya draf yang bisa dihapus.');
        }

        $hero = $campaign->hero_image_path;
        $campaign->delete();
        PublicImage::delete($hero);
    }
}
