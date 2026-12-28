<?php

declare(strict_types=1);

return [
    /*
     * Lama stok ditahan untuk pesanan yang belum dibayar. Tahap 6: samakan dengan `expiry` Snap Midtrans.
     * Setelah lewat, `neoskara:release-expired-orders` mengembalikan stok dan menandai pesanan kedaluwarsa.
     */
    'reservation_hours' => (int) env('CHECKOUT_RESERVATION_HOURS', 24),

    // Pesanan menunggu pembayaran per akun. Mencegah satu akun menahan stok banyak sekaligus.
    'max_pending_orders' => (int) env('CHECKOUT_MAX_PENDING_ORDERS', 3),

    // Percobaan buat pesanan per akun per menit.
    'place_per_minute' => (int) env('CHECKOUT_PLACE_PER_MINUTE', 6),
];
