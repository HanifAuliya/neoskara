<?php

declare(strict_types=1);

namespace App\Actions\Admin\Campaigns;

use App\Enums\CampaignStatus;
use App\Jobs\PrepareCampaignRecipients;
use App\Models\EmailCampaign;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mulai kirim sekarang, atau jadwalkan. Kampanye terjadwal dimulai oleh perintah
 * `neoskara:send-scheduled-campaigns` (scheduler tiap menit).
 */
final class StartCampaign
{
    public function handle(EmailCampaign $campaign, ?Carbon $scheduledAt = null): void
    {
        DB::transaction(function () use ($campaign, $scheduledAt): void {
            $campaign = EmailCampaign::query()->lockForUpdate()->findOrFail($campaign->id);

            if ($scheduledAt !== null && $scheduledAt->isFuture()) {
                $campaign->transitionTo(CampaignStatus::Scheduled);
                $campaign->scheduled_at = $scheduledAt;
                $campaign->save();

                return;
            }

            $campaign->transitionTo(CampaignStatus::Sending);
            $campaign->started_at = now();
            $campaign->save();

            PrepareCampaignRecipients::dispatch($campaign->id)->afterCommit();
        });

        $campaign->refresh();
    }
}
