<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Admin\Campaigns\CompleteCampaignIfFinished;
use App\Enums\CampaignStatus;
use App\Enums\RecipientStatus;
use App\Mail\CampaignMail;
use App\Models\CampaignRecipient;
use App\Models\EmailCampaign;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Kirim satu batch. Setiap penerima "diklaim" dulu (pending → sending lewat UPDATE bersyarat),
 * jadi walau job diulang atau dua worker jalan bersamaan, satu orang paling banyak dikirimi sekali.
 */
final class SendCampaignBatch implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    /**
     * @param  list<int>  $recipientIds
     */
    public function __construct(
        public readonly int $campaignId,
        public readonly array $recipientIds,
    ) {}

    public function handle(CompleteCampaignIfFinished $complete): void
    {
        $campaign = EmailCampaign::query()->find($this->campaignId);
        if ($campaign === null || $campaign->status !== CampaignStatus::Sending) {
            return;
        }

        foreach ($this->recipientIds as $recipientId) {
            $claimed = CampaignRecipient::query()
                ->whereKey($recipientId)
                ->where('email_campaign_id', $campaign->id)
                ->where('status', RecipientStatus::Pending->value)
                ->update(['status' => RecipientStatus::Sending->value, 'updated_at' => now()]);

            if ($claimed === 0) {
                continue;
            }

            $recipient = CampaignRecipient::query()->with('subscriber')->findOrFail($recipientId);
            $subscriber = $recipient->subscriber;

            // Status dicek lagi saat kirim: yang berhenti langganan setelah kampanye mulai tidak dikirimi.
            if (! $subscriber->status->receivesMarketing()) {
                $recipient->forceFill(['status' => RecipientStatus::Skipped])->save();

                continue;
            }

            try {
                Mail::to($subscriber->email)->send(new CampaignMail($campaign, $subscriber));
            } catch (Throwable $e) {
                $recipient->forceFill(['status' => RecipientStatus::Failed, 'error' => Str::limit($e->getMessage(), 250)])->save();
                EmailCampaign::query()->whereKey($campaign->id)->increment('failed_count');
                report($e);

                continue;
            }

            $recipient->forceFill(['status' => RecipientStatus::Sent, 'sent_at' => now()])->save();
            EmailCampaign::query()->whereKey($campaign->id)->increment('sent_count');
        }

        $complete->handle($campaign->id);
    }
}
