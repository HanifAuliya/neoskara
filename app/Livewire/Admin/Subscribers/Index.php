<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Subscribers;

use App\Actions\Admin\Subscribers\AddSubscriber;
use App\Actions\Admin\Subscribers\SearchSubscribers;
use App\Actions\Newsletter\UnsubscribeSubscriber;
use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    public string $newEmail = '';

    public string $newName = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Subscriber::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function add(AddSubscriber $addSubscriber): void
    {
        $this->authorize('create', Subscriber::class);

        $this->validate([
            'newEmail' => ['required', 'string', 'email', 'max:255'],
            'newName' => ['nullable', 'string', 'max:120'],
        ], attributes: [
            'newEmail' => __('admin.subscribers.email'),
            'newName' => __('admin.subscribers.name'),
        ]);

        $addSubscriber->handle($this->newEmail, $this->newName);

        session()->flash('status', __('admin.subscribers.added', ['email' => $this->newEmail]));
        $this->reset('newEmail', 'newName');
    }

    public function unsubscribe(int $id, UnsubscribeSubscriber $unsubscribe): void
    {
        $subscriber = Subscriber::query()->findOrFail($id);
        $this->authorize('update', $subscriber);

        $unsubscribe->handle($subscriber);
        session()->flash('status', __('admin.subscribers.unsubscribed', ['email' => $subscriber->email]));
    }

    public function render(SearchSubscribers $searchSubscribers): View
    {
        $status = SubscriberStatus::tryFrom($this->status);

        $counts = Subscriber::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('livewire.admin.subscribers.index', [
            'subscribers' => $searchSubscribers->handle($this->search, $status),
            'statuses' => SubscriberStatus::cases(),
            'counts' => $counts,
            'exportUrl' => route('admin.subscribers.export', array_filter(['q' => $this->search, 'status' => $status?->value])),
        ])->title(__('admin.subscribers.title'));
    }
}
