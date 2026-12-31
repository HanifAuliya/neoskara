<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Orders;

use App\Actions\Admin\Orders\SearchOrders;
use App\Enums\OrderEmail;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Orders\OrderEmailSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** CMS > Pesanan: daftar (filter status, cari, terbaru dulu) + pengaturan email ke pembeli. */
#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    /** @var array<string, bool> */
    public array $emails = [];

    public ?string $notice = null;

    public function mount(OrderEmailSettings $settings): void
    {
        $this->authorize('manage', Order::class);
        $this->emails = $settings->all();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function saveEmails(OrderEmailSettings $settings): void
    {
        $this->authorize('manage', Order::class);
        $settings->save(array_map(fn ($value): bool => (bool) $value, $this->emails));
        $this->emails = $settings->all();
        $this->notice = __('admin.orders.emails_saved');
    }

    public function render(SearchOrders $searchOrders): View
    {
        return view('livewire.admin.orders.index', [
            'orders' => $searchOrders->handle($this->search, OrderStatus::tryFrom($this->status)),
            'statuses' => OrderStatus::cases(),
            'emailTypes' => OrderEmail::cases(),
            'total' => Order::query()->count(),
        ])->title(__('admin.orders.title'));
    }
}
