<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Customers;

use App\Actions\Admin\Customers\SearchCustomers;
use App\Models\User;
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

    #[Url(as: 'verifikasi', except: '')]
    public string $verified = '';

    #[Url(as: 'promo', except: '')]
    public string $consent = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'verified', 'consent'], true)) {
            $this->resetPage();
        }
    }

    public function render(SearchCustomers $searchCustomers): View
    {
        $verified = in_array($this->verified, ['verified', 'unverified'], true) ? $this->verified : null;
        $consent = in_array($this->consent, ['yes', 'no'], true) ? $this->consent : null;

        return view('livewire.admin.customers.index', [
            'customers' => $searchCustomers->handle($this->search, $verified, $consent),
            'total' => User::query()->customers()->count(),
        ])->title(__('admin.customers.title'));
    }
}
