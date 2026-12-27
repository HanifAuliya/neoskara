<?php

declare(strict_types=1);

return [
    /*
     * Pengiriman kampanye di hosting bersama (Hostinger): email dikirim per batch lewat antrean
     * database, dan batch berikutnya ditunda supaya tidak melewati batas kirim SMTP per jam/hari.
     * 20 email / 60 detik ≈ 1.200 email per jam. Sesuaikan dengan batas paket email Hostinger.
     */
    'batch_size' => (int) env('NEWSLETTER_BATCH_SIZE', 20),
    'batch_delay_seconds' => (int) env('NEWSLETTER_BATCH_DELAY', 60),

    // Kirim tes dibatasi supaya form tidak dipakai mengirim email ke sembarang alamat.
    'test_sends_per_hour' => 20,
];
