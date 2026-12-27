<?php

declare(strict_types=1);

namespace App\Actions\Admin\Campaigns;

use App\Models\EmailCampaign;
use App\Models\User;
use App\Support\PublicImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

final class SaveCampaign
{
    /**
     * Hanya draf yang bisa diubah. Foto hero baru menggantikan yang lama; berkas lama dihapus setelah tersimpan.
     *
     * @param  array{name: string, subject: string, preheader: string|null, heading: string, body: string, hero_image_alt: string|null, product_ids: list<int>, button_text: string|null, button_url: string|null}  $data
     */
    public function handle(?EmailCampaign $campaign, array $data, User $editor, ?UploadedFile $hero = null, bool $removeHero = false): EmailCampaign
    {
        if ($campaign !== null && ! $campaign->status->isEditable()) {
            throw new LogicException('Kampanye yang sudah dijadwalkan atau dikirim tidak bisa diubah.');
        }

        $campaign ??= new EmailCampaign;
        $oldHero = $campaign->hero_image_path;
        $newHero = null;

        if ($hero !== null) {
            $newHero = $hero->store(PublicImage::UPLOAD_PREFIX.'campaigns', PublicImage::DISK);
            if ($newHero === false) {
                throw new RuntimeException('Gagal menyimpan foto kampanye.');
            }
        }

        try {
            DB::transaction(function () use ($campaign, $data, $editor, $newHero, $removeHero): void {
                $campaign->fill($data);
                if ($newHero !== null) {
                    $campaign->hero_image_path = $newHero;
                } elseif ($removeHero) {
                    $campaign->hero_image_path = null;
                    $campaign->hero_image_alt = null;
                }
                $campaign->created_by ??= $editor->id;
                $campaign->save();
            });
        } catch (\Throwable $e) {
            PublicImage::delete($newHero);

            throw $e;
        }

        if ($oldHero !== null && $oldHero !== $campaign->hero_image_path) {
            PublicImage::delete($oldHero);
        }

        return $campaign;
    }
}
