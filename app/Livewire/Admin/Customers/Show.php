<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Customers;

use App\Actions\Cart\GetCartContents;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Show extends Component
{
    public User $customer;

    public function mount(User $customer): void
    {
        $this->authorize('view', $customer);
        $this->customer = $customer->load('subscriber');
    }

    public function render(GetCartContents $getCart): View
    {
        $cart = $this->customer->cart()->first();

        return view('livewire.admin.customers.show', [
            'addresses' => $this->customer->addresses()->orderByDesc('is_default')->orderBy('id')->get(),
            'cart' => $cart,
            'cartContents' => $getCart->handle($cart),
            'orders' => $this->customer->orders()->latest('id')->limit(20)->get(),
        ])->title($this->customer->name);
    }
}
