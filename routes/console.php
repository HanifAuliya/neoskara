<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

/*
 * Hosting bersama (Hostinger) tidak bisa menjalankan worker antrean terus-menerus. Satu cron
 * `* * * * * php artisan schedule:run` menjalankan semua di bawah ini tiap menit:
 * 1. memulai kampanye email yang jadwalnya sudah tiba,
 * 2. menjalankan worker antrean sampai antrean kosong (maks. 50 detik, supaya selesai sebelum menit berikutnya).
 * Sekali sehari: membersihkan antrean gagal lama dan data kunjungan analitik yang melewati masa simpan.
 */
Schedule::command('neoskara:send-scheduled-campaigns')
    ->everyMinute()
    ->withoutOverlapping(10);

Schedule::command('queue:work database --stop-when-empty --max-time=50 --tries=3 --timeout=45 --sleep=3')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::command('queue:prune-failed --hours=720')->daily();

Schedule::command('neoskara:prune-page-views')->dailyAt('03:15')->withoutOverlapping(30);
