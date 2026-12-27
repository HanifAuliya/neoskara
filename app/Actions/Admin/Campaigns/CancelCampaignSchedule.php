<?php

declare(strict_types=1);

namespace App\Actions\Admin\Campaigns;

use App\Enums\CampaignStatus;
use App\Models\EmailCampaign;
use Illuminate\Support\Facades\DB;

final class CancelCampaignSchedule
{
    public function handle(EmailCampaign $campaign): void
    {
        DB::transaction(function () use ($campaign): void {
            $locked = EmailCampaign::query()->lockForUpdate()->findOrFail($campaign->id);
            $locked->transitionTo(CampaignStatus::Draft);
            $locked->scheduled_at = null;
            $locked->save();
        });

        $campaign->refresh();
    }
}
