<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Actions\Admin\GetDashboardStats;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function render(GetDashboardStats $stats): View
    {
        return view('livewire.admin.dashboard', [
            'stats' => $stats->handle(),
        ])->title(__('admin.dashboard.title'));
    }
}
