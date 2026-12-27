<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Analytics;

use App\Actions\Analytics\GetAnalyticsReport;
use App\Enums\AnalyticsPeriod;
use App\Support\Analytics\DateRange;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Dasbor analisis. Komponen hanya memegang filter; semua hitungan di GetAnalyticsReport. */
#[Layout('layouts.admin')]
class Index extends Component
{
    #[Url(as: 'periode', except: '30-hari')]
    public string $period = '30-hari';

    #[Url(as: 'dari', except: '')]
    public string $from = '';

    #[Url(as: 'sampai', except: '')]
    public string $to = '';

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    public function updatedPeriod(): void
    {
        if ($this->period === AnalyticsPeriod::Custom->value && ($this->from === '' || $this->to === '')) {
            $default = DateRange::forPeriod(AnalyticsPeriod::Month);
            $this->from = $default->startDate();
            $this->to = $default->endDate();
        }

        if ($this->period !== AnalyticsPeriod::Custom->value) {
            $this->from = '';
            $this->to = '';
        }
    }

    public function render(GetAnalyticsReport $getReport): View
    {
        Gate::authorize('access-admin');

        $period = AnalyticsPeriod::tryFrom($this->period) ?? AnalyticsPeriod::Month;
        $invalid = false;

        if ($period === AnalyticsPeriod::Custom) {
            try {
                $range = DateRange::custom($this->from, $this->to);
            } catch (InvalidArgumentException) {
                $invalid = true;
                $range = DateRange::forPeriod(AnalyticsPeriod::Month);
            }
        } else {
            $range = DateRange::forPeriod($period);
        }

        return view('livewire.admin.analytics.index', [
            'periods' => AnalyticsPeriod::cases(),
            'activePeriod' => $period,
            'range' => $range,
            'previous' => $range->previous(),
            'invalidRange' => $invalid,
            'report' => $getReport->handle($range),
        ])->title(__('admin.analytics.title'));
    }
}
