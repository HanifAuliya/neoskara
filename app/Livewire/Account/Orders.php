<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/** Semua pesanan milik pembeli (/akun/pesanan). Hanya pesanan akun yang sedang masuk. */
class Orders extends Component
{
    use WithPagination;

    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return view('livewire.account.orders', [
            'orders' => $user->orders()->withCount('items')->latest('id')->paginate(10),
        ])->title(__('store.order.list_title'));
    }
}
