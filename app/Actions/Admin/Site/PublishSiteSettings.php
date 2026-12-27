<?php

declare(strict_types=1);

namespace App\Actions\Admin\Site;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;

/** Terbitkan draf tema & teks sekaligus, supaya pengunjung tidak melihat kombinasi setengah jadi. */
final class PublishSiteSettings
{
    public function handle(): void
    {
        DB::transaction(function (): void {
            foreach (SiteSetting::KEYS as $key) {
                $setting = SiteSetting::for($key);
                $setting->published = $setting->draft;
                $setting->published_at = now();
                $setting->save();
            }
        });
    }
}
