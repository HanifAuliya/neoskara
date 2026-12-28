{{--
    Riwayat pesanan. Tabel pesanan dibuat di Tahap 5 (PlaceOrder); sampai saat itu selalu kosong.
    Tahap 5: kirim `$orders` (pesanan milik akun ini, terbaru dulu) dari App\Livewire\Account\Dashboard
    dan ganti empty state ini dengan daftar nomor, tanggal, total, status, dan resi.
--}}
<section class="border border-line bg-surface-raised p-5 sm:p-7" aria-labelledby="account-orders" data-account-orders>
    <h2 id="account-orders" class="text-2xl">{{ __('store.account.orders_title') }}</h2>
    <div class="mt-5 border border-dashed border-line px-5 py-8 text-center">
        <p class="font-bold">{{ __('store.account.orders_empty') }}</p>
        <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">{{ __('store.account.orders_empty_text') }}</p>
        <x-button :href="route('shop')" wire:navigate size="sm" variant="outline" class="mt-5">{{ __('store.account.orders_cta') }}</x-button>
    </div>
</section>
