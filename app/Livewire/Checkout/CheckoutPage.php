<?php

declare(strict_types=1);

namespace App\Livewire\Checkout;

use App\Actions\Account\Addresses\SaveAddress;
use App\Actions\Cart\CapCartQuantities;
use App\Actions\Checkout\GetCheckoutSummary;
use App\Actions\Checkout\PlaceOrder;
use App\Livewire\Concerns\PicksShippingArea;
use App\Livewire\Forms\AddressForm;
use App\Models\Address;
use App\Models\User;
use App\Support\Cart\CartResolver;
use App\Support\Checkout\CheckoutSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman checkout (/checkout, butuh masuk). Hanya memilih alamat dan layanan kurir lalu
 * memanggil PlaceOrder; harga, ongkir, dan total selalu dihitung ulang di server.
 */
class CheckoutPage extends Component
{
    use PicksShippingArea;

    public ?int $addressId = null;

    public ?string $rateKey = null;

    public AddressForm $form;

    public bool $showAddressForm = false;

    /** Total yang sedang tampil. PlaceOrder menolak kalau total sebenarnya berbeda (harga/ongkir berubah). */
    #[Locked]
    public int $shownTotal = 0;

    /** @var list<string> */
    public array $notices = [];

    /** @var list<string> */
    public array $errorsList = [];

    public function mount(CartResolver $carts, CapCartQuantities $cap): void
    {
        $cart = $carts->current();
        if ($cart === null || ! $cart->items()->exists()) {
            $this->redirectRoute('cart', navigate: true);

            return;
        }

        $this->notices = $cap->handle($cart);

        $default = $this->user()->addresses()->orderByDesc('is_default')->orderBy('id')->first();
        $this->addressId = $default?->id;
        if ($default === null) {
            $this->openAddressForm();
        }
    }

    public function updatedAddressId(): void
    {
        $this->rateKey = null;
        $this->errorsList = [];
    }

    public function updatedRateKey(): void
    {
        $this->errorsList = [];
    }

    public function openAddressForm(): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->form->is_default = ! $this->user()->addresses()->exists();
        $this->showAddressForm = true;
    }

    public function cancelAddressForm(): void
    {
        $this->form->reset();
        $this->form->resetValidation();
        $this->resetAreaPicker();
        $this->showAddressForm = false;
    }

    public function saveAddress(SaveAddress $save): void
    {
        $this->resolveChosenArea(null);
        $this->form->validate();
        $address = $save->handle($this->user(), null, $this->form->data(), $this->form->is_default);

        $this->cancelAddressForm();
        $this->addressId = $address->id;
        $this->rateKey = null;
    }

    public function placeOrder(PlaceOrder $place, CartResolver $carts): void
    {
        $this->errorsList = [];
        if ($this->addressId === null || $this->rateKey === null) {
            $this->errorsList = [__('store.checkout.choose_address_and_rate')];

            return;
        }

        try {
            $order = $place->handle($this->user(), $this->addressId, $this->rateKey, $this->shownTotal);
        } catch (ValidationException $exception) {
            $this->errorsList = array_values(array_map('strval', collect($exception->errors())->flatten()->all()));

            return;
        }

        $carts->flush();
        $this->dispatch('cart-updated', count: 0);
        session()->flash('notice', __('store.checkout.placed'));
        $this->redirectRoute('orders.show', ['order' => $order->number], navigate: true);
    }

    public function render(CartResolver $carts, GetCheckoutSummary $getSummary): View
    {
        $addresses = $this->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get();
        $address = $this->selectedAddress($addresses);
        $summary = $getSummary->handle($carts->current(), $address, $this->rateKey);

        // Layanan termurah dipilih otomatis; pilihan yang sudah tidak ada (alamat/berat berubah) diganti.
        if ($summary->selectedRate === null && $summary->rates !== []) {
            $this->rateKey = $summary->rates[0]->key();
            $summary = new CheckoutSummary($summary->contents, $summary->rates, $summary->rates[0], null);
        }
        $this->shownTotal = $summary->total() ?? 0;

        return view('livewire.checkout.page', [
            'addresses' => $addresses,
            'address' => $address,
            'summary' => $summary,
            'max' => Address::MAX_PER_USER,
        ])->title(__('store.checkout.title'));
    }

    /** @param  EloquentCollection<int, Address>  $addresses */
    private function selectedAddress(EloquentCollection $addresses): ?Address
    {
        // Id dari browser hanya dicari di alamat milik akun ini.
        $address = $addresses->firstWhere('id', $this->addressId);
        if ($address === null) {
            $this->addressId = null;
        }

        return $address;
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
