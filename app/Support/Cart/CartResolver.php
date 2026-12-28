<?php

declare(strict_types=1);

namespace App\Support\Cart;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Keranjang untuk request ini: milik akun yang masuk, atau keranjang tamu dari cookie.
 *
 * Cookie tamu berisi token acak 40 karakter (dienkripsi middleware EncryptCookies, httponly,
 * SameSite=Lax, secure di HTTPS). Database hanya menyimpan sha256 token, jadi isi tabel
 * `carts` tidak bisa dipakai untuk membuka keranjang orang lain.
 */
final class CartResolver
{
    private const string TOKEN_PATTERN = '/^[A-Za-z0-9]{40}$/';

    private ?Request $request = null;

    private bool $resolved = false;

    private ?Cart $cart = null;

    private ?int $count = null;

    /** Keranjang saat ini tanpa membuat yang baru. */
    public function current(): ?Cart
    {
        $this->syncRequest();

        if (! $this->resolved) {
            $user = $this->user();
            $this->cart = $user !== null
                ? Cart::query()->where('user_id', $user->id)->first()
                : $this->guestCart();
            $this->resolved = true;
        }

        return $this->cart;
    }

    /** Keranjang saat ini, dibuat kalau belum ada. Masa berlaku keranjang tamu diperpanjang. */
    public function currentOrCreate(): Cart
    {
        $cart = $this->current();
        $user = $this->user();

        if ($cart === null) {
            if ($user !== null) {
                $cart = Cart::query()->createOrFirst(['user_id' => $user->id]);
            } else {
                $token = Str::random(40);
                $cart = Cart::query()->create([
                    'session_token' => self::hash($token),
                    'expires_at' => now()->addDays($this->guestDays()),
                ]);
                $this->queueCookie($token);
            }
        } elseif ($user === null) {
            $cart->expires_at = now()->addDays($this->guestDays());
            $cart->save();
            $token = $this->guestToken();
            if ($token !== null) {
                $this->queueCookie($token);
            }
        }

        $this->cart = $cart;
        $this->resolved = true;
        $this->count = null;

        return $cart;
    }

    /** Keranjang tamu dari cookie (juga dipakai saat login untuk digabung ke keranjang akun). */
    public function guestCart(): ?Cart
    {
        $token = $this->guestToken();
        if ($token === null) {
            return null;
        }

        return Cart::query()
            ->whereNull('user_id')
            ->where('session_token', self::hash($token))
            ->where('expires_at', '>', now())
            ->first();
    }

    /** Jumlah barang (total kuantitas) untuk badge di navbar. */
    public function count(): int
    {
        $this->syncRequest();

        if ($this->count === null) {
            $cart = $this->current();
            $this->count = $cart === null ? 0 : (int) $cart->items()->sum('quantity');
        }

        return $this->count;
    }

    public function forgetGuestCookie(): void
    {
        Cookie::queue(Cookie::forget((string) config('cart.guest_cookie')));
    }

    /** Hitung ulang badge setelah isi keranjang berubah. */
    public function forgetCount(): void
    {
        $this->count = null;
    }

    /** Lupakan keranjang yang sudah dibaca (mis. setelah login atau logout). */
    public function flush(): void
    {
        $this->resolved = false;
        $this->cart = null;
        $this->count = null;
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private function guestToken(): ?string
    {
        $token = request()->cookie((string) config('cart.guest_cookie'));

        return is_string($token) && preg_match(self::TOKEN_PATTERN, $token) === 1 ? $token : null;
    }

    private function queueCookie(string $token): void
    {
        Cookie::queue(Cookie::make(
            name: (string) config('cart.guest_cookie'),
            value: $token,
            minutes: $this->guestDays() * 24 * 60,
            path: '/',
            secure: (bool) (config('session.secure') ?? request()->isSecure()),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));
    }

    private function guestDays(): int
    {
        return max(1, (int) config('cart.guest_days'));
    }

    private function user(): ?User
    {
        $user = Auth::guard('web')->user();

        return $user instanceof User ? $user : null;
    }

    /** Service ini scoped; kalau dipakai lagi oleh request lain (test, worker panjang), mulai dari awal. */
    private function syncRequest(): void
    {
        $request = request();
        if ($this->request !== $request) {
            $this->request = $request;
            $this->flush();
        }
    }
}
