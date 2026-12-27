<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Admin\Campaigns\CompleteCampaignIfFinished;
use App\Enums\CampaignStatus;
use App\Enums\RecipientStatus;
use App\Models\CampaignRecipient;
use App\Models\EmailCampaign;
use App\Models\Subscriber;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;

/**
 * Mencatat semua pelanggan berstatus `subscribed` sebagai penerima (satu baris per pelanggan,
 * dijaga unique index), lalu membagi penerima yang belum dikirimi ke batch kecil.
 * Aman dijalankan ulang: penerima lama tidak diduplikasi dan yang sudah terkirim tidak dikirim lagi.
 */
final class PrepareCampaignRecipients implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $campaignId) {}

    public function uniqueId(): string
    {
        return (string) $this->campaignId;
    }

    public function handle(CompleteCampaignIfFinished $complete): void
    {
        $campaign = EmailCampaign::query()->find($this->campaignId);
        if ($campaign === null || $campaign->status !== CampaignStatus::Sending) {
            return;
        }

        Subscriber::query()->subscribed()->select('id')->chunkById(500, function (Collection $subscribers) use ($campaign): void {
            $now = now();
            CampaignRecipient::query()->insertOrIgnore($subscribers->map(fn (Subscriber $subscriber): array => [
                'email_campaign_id' => $campaign->id,
                'subscriber_id' => $subscriber->id,
                'status' => RecipientStatus::Pending->value,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        });

        $campaign->forceFill([
            'recipients_count' => $campaign->recipients()->count(),
            'prepared_at' => now(),
        ])->save();

        self::dispatchBatches($campaign);

        $complete->handle($campaign->id);
    }

    /** Batch ke-n ditunda n × jeda, supaya pengiriman tersebar dan tidak melewati batas SMTP hosting. */
    public static function dispatchBatches(EmailCampaign $campaign): void
    {
        $size = max(1, (int) config('newsletter.batch_size', 25));
        $delay = max(0, (int) config('newsletter.batch_delay_seconds', 60));
        $batch = 0;

        $campaign->recipients()
            ->where('status', RecipientStatus::Pending->value)
            ->select('id')
            ->chunkById($size, function (Collection $recipients) use ($campaign, $delay, &$batch): void {
                $ids = $recipients->map(fn (CampaignRecipient $recipient): int => $recipient->id)->values()->all();
                SendCampaignBatch::dispatch($campaign->id, $ids)->delay(now()->addSeconds($batch * $delay));
                $batch++;
            });
    }
}
