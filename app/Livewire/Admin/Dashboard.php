<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Actions\Admin\GetDashboardStats;
use App\Actions\Analytics\GetAnalyticsReport;
use App\Enums\AnalyticsPeriod;
use App\Support\Analytics\DateRange;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function render(GetDashboardStats $stats, GetAnalyticsReport $analytics): View
    {
        return view('livewire.admin.dashboard', [
            'stats' => $stats->handle(),
            'traffic' => $analytics->handle(DateRange::forPeriod(AnalyticsPeriod::Week)),
        ])->title(__('admin.dashboard.title'));
    }
}
