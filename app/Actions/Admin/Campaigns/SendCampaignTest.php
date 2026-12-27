<?php

declare(strict_types=1);

namespace App\Actions\Admin\Campaigns;

use App\Mail\CampaignMail;
use App\Models\EmailCampaign;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class SendCampaignTest
{
    /** Email tes dikirim langsung (bukan antrean) supaya admin langsung tahu kalau SMTP bermasalah. */
    public function handle(EmailCampaign $campaign, string $email, User $admin): void
    {
        $key = 'campaign-test:'.$admin->id;
        $max = (int) config('newsletter.test_sends_per_hour', 20);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages([
                'testEmail' => __('admin.campaigns.test_throttled', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }
        RateLimiter::hit($key, 3600);

        Mail::to($email)->send(new CampaignMail($campaign));
    }
}
