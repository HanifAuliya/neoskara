<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Campaigns;

use App\Models\EmailCampaign;
use App\Models\Subscriber;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', EmailCampaign::class);
    }

    public function render(): View
    {
        return view('livewire.admin.campaigns.index', [
            'campaigns' => EmailCampaign::query()->latest()->orderByDesc('id')->paginate(20),
            'subscribedCount' => Subscriber::query()->subscribed()->count(),
        ])->title(__('admin.campaigns.title'));
    }
}
