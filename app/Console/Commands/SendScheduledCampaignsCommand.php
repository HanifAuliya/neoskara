<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Admin\Campaigns\CompleteCampaignIfFinished;
use App\Actions\Admin\Campaigns\StartCampaign;
use App\Enums\CampaignStatus;
use App\Enums\RecipientStatus;
use App\Jobs\PrepareCampaignRecipients;
use App\Models\EmailCampaign;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Dijalankan scheduler tiap menit. Memulai kampanye terjadwal yang waktunya sudah lewat, dan
 * memulihkan kampanye yang macet (mis. worker hosting dihentikan di tengah batch).
 */
#[Signature('neoskara:send-scheduled-campaigns')]
#[Description('Mulai kampanye email terjadwal dan lanjutkan kampanye yang macet')]
final class SendScheduledCampaignsCommand extends Command
{
    /** Batch yang tidak bergerak selama ini dianggap macet. */
    public const int STALE_MINUTES = 15;

    public function handle(StartCampaign $start, CompleteCampaignIfFinished $complete): int
    {
        $due = EmailCampaign::query()
            ->where('status', CampaignStatus::Scheduled->value)
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($due as $campaign) {
            $start->handle($campaign);
            $this->info("Kampanye #{$campaign->id} mulai dikirim.");
        }

        $stale = now()->subMinutes(self::STALE_MINUTES);
        $sending = EmailCampaign::query()->where('status', CampaignStatus::Sending->value)->get();

        foreach ($sending as $campaign) {
            // Penerima yang sudah diklaim tapi tidak selesai: tidak dikirim ulang (bisa jadi email sudah
            // keluar sebelum worker berhenti), ditandai gagal supaya kampanye bisa selesai.
            $stuck = $campaign->recipients()
                ->where('status', RecipientStatus::Sending->value)
                ->where('updated_at', '<', $stale)
                ->update(['status' => RecipientStatus::Failed->value, 'error' => 'Proses kirim terhenti; tidak dikirim ulang.', 'updated_at' => now()]);
            if ($stuck > 0) {
                $campaign->increment('failed_count', $stuck);
            }

            $lastActivity = $campaign->recipients()->max('updated_at');
            $isStalled = ($campaign->started_at?->lt($stale) ?? false) && ($lastActivity === null || Carbon::parse($lastActivity)->lt($stale));
            $hasPending = $campaign->recipients()->where('status', RecipientStatus::Pending->value)->exists();

            if ($isStalled && $hasPending) {
                PrepareCampaignRecipients::dispatchBatches($campaign);
                $campaign->recipients()->where('status', RecipientStatus::Pending->value)->update(['updated_at' => now()]);
                $this->info("Kampanye #{$campaign->id} dilanjutkan.");
            } elseif ($campaign->prepared_at === null && ($campaign->started_at?->lt($stale) ?? true)) {
                // Job penyusun daftar penerima tidak pernah selesai: jalankan lagi (aman diulang).
                PrepareCampaignRecipients::dispatch($campaign->id);
            }

            $complete->handle($campaign->id);
        }

        return self::SUCCESS;
    }
}
