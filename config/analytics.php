<?php

declare(strict_types=1);

return [
    /*
     * Analitik kunjungan buatan sendiri (tanpa cookie, tanpa skrip pihak ketiga, tanpa IP mentah).
     * Lihat PLAN.md bagian 15.
     */
    'enabled' => (bool) env('ANALYTICS_ENABLED', true),

    // Kira-kira 13 bulan, supaya perbandingan "12 bulan" dengan periode sebelumnya tetap punya data awal.
    'retention_days' => (int) env('ANALYTICS_RETENTION_DAYS', 395),

    // Hasil dasbor disimpan sebentar supaya membuka ulang halaman tidak menghitung ulang semuanya.
    'cache_seconds' => (int) env('ANALYTICS_CACHE_SECONDS', 300),
];
