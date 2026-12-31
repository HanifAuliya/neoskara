<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Checkout\CancelOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Detail pesanan milik pembeli (/akun/pesanan/{nomor}). Halaman ini hanya menampilkan status dari database. */
class OrderShow extends Component
{
    #[Locked]
    public int $orderId;

    public ?string $notice = null;

    public ?string $error = null;

    public function mount(Order $order): void
    {
        $this->authorize('view', $order);
        $this->orderId = $order->id;
        $this->notice = session('notice');
    }

    public function cancel(CancelOrder $cancel): void
    {
        $order = $this->order();
        $this->authorize('cancel', $order);
        $this->error = null;

        try {
            $cancel->handle($this->user(), $order);
            $this->notice = __('store.order.cancelled');
        } catch (ValidationException $exception) {
            $this->error = (string) collect($exception->errors())->flatten()->first();
        }
    }

    public function render(): View
    {
        $order = $this->order();
        $order->load(['items', 'histories']);

        return view('livewire.account.order-show', ['order' => $order])
            ->title(__('store.order.title', ['number' => $order->number]));
    }

    private function order(): Order
    {
        $order = $this->user()->orders()->whereKey($this->orderId)->firstOrFail();
        $this->authorize('view', $order);

        return $order;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
