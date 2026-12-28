<?php

declare(strict_types=1);

namespace App\Livewire\Account;

use App\Actions\Account\Addresses\DeleteAddress;
use App\Actions\Account\Addresses\SaveAddress;
use App\Actions\Account\Addresses\SetDefaultAddress;
use App\Livewire\Concerns\PicksShippingArea;
use App\Livewire\Forms\AddressForm;
use App\Models\Address;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Halaman "Alamat tersimpan" (/akun/alamat). Setiap id dari browser dicari di alamat milik akun ini + Policy. */
class Addresses extends Component
{
    use PicksShippingArea;

    public AddressForm $form;

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public ?string $notice = null;

    public function create(): void
    {
        $this->resetForm();
        if ($this->user()->addresses()->count() >= Address::MAX_PER_USER) {
            $this->notice = __('store.address.limit_reached', ['max' => Address::MAX_PER_USER]);

            return;
        }

        $this->form->is_default = ! $this->user()->addresses()->exists();
        $this->showForm = true;
    }

    public function edit(mixed $id): void
    {
        $address = $this->find($id);
        $this->authorize('update', $address);

        $this->resetForm();
        $this->form->fillFrom($address);
        $this->editingId = $address->id;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(SaveAddress $save): void
    {
        $address = null;
        if ($this->editingId !== null) {
            $address = $this->find($this->editingId);
            $this->authorize('update', $address);
        }

        $this->resolveChosenArea($address);
        $this->form->validate();
        $save->handle($this->user(), $address, $this->form->data(), $this->form->is_default);

        $this->resetForm();
        $this->notice = __('store.address.saved');
    }

    public function makeDefault(mixed $id, SetDefaultAddress $setDefault): void
    {
        $address = $this->find($id);
        $this->authorize('update', $address);

        $setDefault->handle($address);
        $this->notice = __('store.address.default_set');
    }

    public function delete(mixed $id, DeleteAddress $delete): void
    {
        $address = $this->find($id);
        $this->authorize('delete', $address);

        $delete->handle($address);
        if ($this->editingId === $address->id) {
            $this->resetForm();
        }
        $this->notice = __('store.address.deleted');
    }

    public function render(): View
    {
        $addresses = $this->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get();

        return view('livewire.account.addresses', [
            'addresses' => $addresses,
            'max' => Address::MAX_PER_USER,
        ])->title(__('store.address.title'));
    }

    private function find(mixed $id): Address
    {
        abort_unless(is_int($id), 404);

        // Dicari di alamat akun ini saja: id alamat orang lain = 404, lalu Policy sebagai lapisan kedua.
        return $this->user()->addresses()->whereKey($id)->firstOrFail();
    }

    private function resetForm(): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->resetValidation();
        $this->resetAreaPicker();
        $this->editingId = null;
        $this->showForm = false;
        $this->notice = null;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
