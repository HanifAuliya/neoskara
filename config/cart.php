<?php

declare(strict_types=1);

return [
    /*
     * Batas jumlah per varian di keranjang. Bisa diganti admin di CMS > Tema & teks > Toko;
     * nilai ini dipakai kalau belum diatur di sana.
     */
    'max_per_item' => (int) env('CART_MAX_PER_ITEM', 10),

    // Batas atas yang boleh diisi admin, supaya angka salah ketik tidak membuka pembelian borongan.
    'max_per_item_limit' => 99,

    // Jumlah baris (varian berbeda) maksimal dalam satu keranjang.
    'max_lines' => (int) env('CART_MAX_LINES', 30),

    // Keranjang tamu: nama cookie dan umur (hari). Diperpanjang setiap kali keranjang diubah.
    'guest_cookie' => 'neoskara_cart',
    'guest_days' => (int) env('CART_GUEST_DAYS', 30),

    // Tambah ke keranjang per IP per menit.
    'add_per_minute' => (int) env('CART_ADD_PER_MINUTE', 30),
];
