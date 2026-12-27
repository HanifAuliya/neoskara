<?php

declare(strict_types=1);

namespace App\Actions\Admin\Site;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;

final class DiscardSiteSettingsDraft
{
    public function handle(): void
    {
        DB::transaction(function (): void {
            foreach (SiteSetting::KEYS as $key) {
                $setting = SiteSetting::for($key);
                $setting->draft = $setting->published ?? [];
                $setting->save();
            }
        });
    }
}
