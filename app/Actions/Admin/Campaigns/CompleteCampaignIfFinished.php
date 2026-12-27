<?php

declare(strict_types=1);

namespace App\Actions\Admin\Campaigns;

use App\Enums\CampaignStatus;
use App\Enums\RecipientStatus;
use App\Models\EmailCampaign;
use Illuminate\Support\Facades\DB;

final class CompleteCampaignIfFinished
{
    public function handle(int $campaignId): void
    {
        DB::transaction(function () use ($campaignId): void {
            $campaign = EmailCampaign::query()->lockForUpdate()->find($campaignId);
            if ($campaign === null || $campaign->status !== CampaignStatus::Sending || $campaign->prepared_at === null) {
                return;
            }

            $open = $campaign->recipients()
                ->whereIn('status', [RecipientStatus::Pending->value, RecipientStatus::Sending->value])
                ->exists();

            if ($open) {
                return;
            }

            $campaign->transitionTo(CampaignStatus::Sent);
            $campaign->finished_at = now();
            $campaign->save();
        });
    }
}
