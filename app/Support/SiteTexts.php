<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Teks toko yang boleh diganti dari CMS (Tampilan situs > Teks). Hanya kunci di daftar ini;
 * teks lain tetap dari lang/id/store.php. Teks kosong = pakai teks bawaan.
 */
final class SiteTexts
{
    public const array KEYS = [
        'store.meta_description' => 300,
        'store.catalog.shop_title' => 60,
        'store.catalog.shop_description' => 300,
        'store.catalog.search_placeholder' => 60,
        'store.catalog.empty_title' => 80,
        'store.catalog.empty_text' => 200,
        'store.catalog.see_all' => 40,
        'store.home.see_all' => 40,
        'store.product.add_to_cart' => 40,
        'store.product.choose_size_first' => 40,
        'store.product.sold_out' => 20,
        'store.product.related' => 60,
        'store.product.size_guide_note' => 300,
        'store.newsletter.placeholder' => 60,
        'store.newsletter.submit' => 30,
        'store.newsletter.check_email' => 200,
        'store.newsletter.consent_note' => 200,
        'store.newsletter.confirmed_text' => 300,
        'store.newsletter.unsubscribed_text' => 300,
        'store.nav.account' => 20,
        'store.nav.login' => 20,
        'store.auth.register_title' => 60,
        'store.auth.register_intro' => 200,
        'store.auth.marketing_consent' => 150,
        'store.auth.privacy_note' => 200,
        'store.auth.login_title' => 60,
        'store.auth.login_intro' => 200,
        'store.auth.signin_title' => 60,
        'store.auth.signin_intro' => 120,
        'store.auth.google_button' => 60,
        'store.auth.auto_subscribe_notice' => 200,
        'store.auth.terms_notice' => 200,
        'store.auth.terms_link' => 60,
        'store.auth.password_login_link' => 60,
        'store.auth.code_sent' => 300,
        'store.auth.forgot_intro' => 300,
        'store.auth.verify_text' => 300,
        'store.account.title' => 60,
        'store.account.orders_title' => 60,
        'store.account.orders_empty' => 80,
        'store.account.orders_empty_text' => 300,
        'store.account.addresses_title' => 60,
        'store.cart.title' => 60,
        'store.cart.empty_title' => 80,
        'store.cart.empty_text' => 300,
        'store.cart.empty_cta' => 40,
        'store.cart.subtotal' => 30,
        'store.cart.shipping_note' => 200,
        'store.cart.checkout' => 40,
        'store.cart.checkout_blocked' => 200,
        'store.cart.checkout_login_note' => 200,
        'store.checkout.title' => 60,
        'store.checkout.place' => 40,
        'store.checkout.place_note' => 300,
        'store.order.payment_soon' => 300,
        'store.cart.continue' => 40,
        'store.cart.remove' => 20,
        'store.cart.unavailable_note' => 200,
        'store.cart.sold_out_note' => 200,
        'store.cart.added_title' => 60,
        'store.cart.view_cart' => 40,
        'store.cart.checkout_short' => 30,
        'store.cart.max_per_item' => 150,
        'store.cart.stock_limit' => 150,
        'store.cart.quantity_capped' => 200,
        'store.address.title' => 60,
        'store.address.intro' => 300,
        'store.address.add' => 40,
        'store.address.empty' => 150,
        'store.address.limit_reached' => 200,
        'store.address.phone_help' => 200,
        'store.address.street_help' => 200,
        'store.address.default_badge' => 20,
    ];

    /**
     * @return array<string, string>
     */
    public static function normalize(mixed $texts): array
    {
        $texts = is_array($texts) ? $texts : [];
        $normalized = [];

        foreach (self::KEYS as $key => $max) {
            $value = $texts[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $normalized[$key] = mb_substr(trim($value), 0, $max);
            }
        }

        return $normalized;
    }

    /** Kunci dengan titik diganti "__" supaya aman dipakai sebagai nama properti Livewire. */
    public static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }
}
