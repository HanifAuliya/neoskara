<?php

declare(strict_types=1);

namespace App\Livewire\Pages;

use App\Actions\Cart\CapCartQuantities;
use App\Actions\Cart\GetCartContents;
use App\Actions\Cart\RemoveCartItem;
use App\Actions\Cart\UpdateCartItem;
use App\Support\Cart\CartResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Halaman keranjang. Id baris dari browser selalu dicari di keranjang milik pengunjung ini
 * (lihat UpdateCartItem/RemoveCartItem), jadi baris keranjang lain tidak bisa disentuh.
 */
class CartPage extends Component
{
    /** @var list<string> */
    public array $notices = [];

    public ?string $error = null;

    public function mount(CartResolver $carts, CapCartQuantities $cap): void
    {
        $cart = $carts->current();
        if ($cart !== null) {
            $this->notices = $cap->handle($cart);
        }
    }

    public function updateQuantity(mixed $itemId, mixed $quantity, CartResolver $carts, UpdateCartItem $update): void
    {
        $this->error = null;
        $cart = $carts->current();
        if ($cart === null || ! is_int($itemId) || ! is_numeric($quantity)) {
            return;
        }

        try {
            $update->handle($cart, $itemId, (int) $quantity);
        } catch (ValidationException $exception) {
            $this->error = (string) collect($exception->errors())->flatten()->first();
        } catch (ModelNotFoundException) {
            // Baris sudah tidak ada di keranjang ini (dihapus di tab lain, atau id milik keranjang lain): cukup muat ulang.
        }

        $this->cartChanged($carts);
    }

    public function remove(mixed $itemId, CartResolver $carts, RemoveCartItem $remove): void
    {
        $this->error = null;
        $cart = $carts->current();
        if ($cart === null || ! is_int($itemId)) {
            return;
        }

        $remove->handle($cart, $itemId);
        $this->notices = [__('store.cart.removed')];
        $this->cartChanged($carts);
    }

    public function render(CartResolver $carts, GetCartContents $getContents): View
    {
        return view('livewire.pages.cart', [
            'contents' => $getContents->handle($carts->current()),
        ])->title(__('store.cart.title'));
    }

    private function cartChanged(CartResolver $carts): void
    {
        $carts->forgetCount();
        $this->dispatch('cart-updated', count: $carts->count());
    }
}
