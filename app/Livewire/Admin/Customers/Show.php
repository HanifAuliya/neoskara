<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Customers;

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

    public function render(): View
    {
        return view('livewire.admin.customers.show')->title($this->customer->name);
    }
}
