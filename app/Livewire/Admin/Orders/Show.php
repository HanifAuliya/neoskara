<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Orders;

use App\Actions\Admin\Orders\ChangeOrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\Orders\TrackingLink;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** CMS > Pesanan > detail: barang, alamat, ongkir, riwayat, ubah status + resi. */
#[Layout('layouts.admin')]
class Show extends Component
{
    #[Locked]
    public int $orderId;

    public string $status = '';

    public string $note = '';

    public string $tracking_courier = '';

    public string $tracking_number = '';

    public ?string $notice = null;

    public function mount(Order $order): void
    {
        $this->authorize('manage', Order::class);
        $this->orderId = $order->id;
        $this->resetForm($order);
    }

    public function save(ChangeOrderStatus $change): void
    {
        $this->authorize('manage', Order::class);
        $admin = auth()->user();
        abort_unless($admin instanceof User, 403);
        $this->notice = null;

        $order = $change->handle($admin, $this->order(), [
            'status' => $this->status,
            'note' => $this->note,
            'tracking_courier' => $this->tracking_courier,
            'tracking_number' => $this->tracking_number,
        ]);

        $this->notice = __('admin.orders.saved', ['status' => $order->status->label()]);
        $this->resetForm($order);
    }

    public function render(): View
    {
        $order = $this->order()->load(['items', 'histories', 'user:id,name,email']);
        $adminIds = $order->histories
            ->filter(fn ($history): bool => $history->actorType() === 'admin')
            ->map(fn ($history): ?int => $history->actorId())
            ->filter()
            ->unique()
            ->values();

        return view('livewire.admin.orders.show', [
            'order' => $order,
            'nextStatuses' => $order->status->adminNextStatuses(),
            'couriers' => TrackingLink::couriers(),
            'adminNames' => User::query()->whereIn('id', $adminIds)->pluck('name', 'id')->all(),
        ])->title(__('admin.orders.detail').' '.$order->number);
    }

    private function order(): Order
    {
        return Order::query()->whereKey($this->orderId)->firstOrFail();
    }

    private function resetForm(Order $order): void
    {
        $this->status = '';
        $this->note = '';
        $this->tracking_number = (string) $order->tracking_number;
        $couriers = TrackingLink::couriers();
        $this->tracking_courier = (string) ($order->tracking_courier
            ?? (array_key_exists($order->courier_code, $couriers) ? $order->courier_code : ''));
    }
}
