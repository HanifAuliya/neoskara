<?php

declare(strict_types=1);

return [
    /*
     * Penyedia ongkir: `biteship` (dipilih Hanif 28 Des 2026, butuh BITESHIP_API_KEY). Selama key
     * kosong, checkout menampilkan "ongkir tidak bisa dihitung" dan tidak membuat pesanan.
     * `fake` (tarif tiruan) hanya untuk test (phpunit.xml) dan ditolak di production.
     */
    'driver' => env('SHIPPING_DRIVER', 'biteship'),

    // Asal pengiriman: Barabai, Hulu Sungai Tengah, Kalimantan Selatan.
    'origin' => [
        'postal_code' => env('SHIPPING_ORIGIN_POSTAL_CODE', '71311'),
    ],

    // Kurir yang ditawarkan di checkout, dipisah koma.
    'couriers' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('SHIPPING_COURIERS', 'jne,jnt,sicepat,pos,anteraja')),
    ))),

    // Tarif disimpan sebentar supaya membuka ulang checkout tidak menghabiskan kuota API.
    'cache_minutes' => (int) env('SHIPPING_CACHE_MINUTES', 30),

    // Batas wajar ongkir satu pesanan; angka di luar ini dianggap jawaban API yang salah.
    'max_price' => (int) env('SHIPPING_MAX_PRICE', 2_000_000),
];
