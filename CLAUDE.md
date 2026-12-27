# CLAUDE.md — Neoskara

Toko online brand pakaian **Neoskara**. Rencana lengkap ada di `PLAN.md`; baca itu dulu sebelum mengerjakan fitur.
Komunikasi dengan Hanif dalam Bahasa Indonesia.

## Stack (jangan diturunkan)

- PHP 8.5 (patch terbaru), Laravel 13, Livewire 4 (≥ 4.2), Alpine.js, Tailwind CSS 4, Vite
- Testing & kualitas: Pest, Larastan (PHPStan), Laravel Pint
- Payment gateway: Midtrans (Snap)

## Perintah

```bash
composer install && npm install
php artisan migrate --seed
composer run dev          # server + vite + queue
php artisan schedule:run  # sama seperti cron hosting: kampanye terjadwal + antrean (lihat PLAN.md bagian 14)
php artisan test          # Pest
vendor/bin/pint           # format
vendor/bin/phpstan analyse
composer audit
```

Sebelum menganggap pekerjaan selesai: test, Pint, PHPStan, dan `composer audit` harus lolos.

## Arsitektur

- **Livewire tipis.** Komponen Livewire hanya mengurus tampilan, state form, dan memanggil Action. Tidak ada query kompleks atau logika bisnis di komponen.
- **Logika bisnis di `app/Actions/`**, satu kelas satu aksi (mis. `AddToCart`, `PlaceOrder`, `HandlePaymentNotification`), dengan method `handle()`.
- **Gateway di balik interface** `app/Payments/PaymentGateway.php`; implementasi Midtrans di `app/Payments/Midtrans/`.
- **Status pakai Enum** (`OrderStatus`, `PaymentStatus`), transisi dicek lewat method di enum/model, bukan `if` tersebar.
- **Uang = integer rupiah.** Kolom `unsignedBigInteger`, tidak pernah float/decimal untuk perhitungan.
- Validasi lewat Form Request / Livewire Form Object. Otorisasi lewat Policy.
- Blade component untuk UI berulang (`x-button`, `x-price`, `x-badge`).

## Aturan pembayaran (wajib, jangan dilewati)

1. Total dihitung ulang di server dari DB. Harga/total dari browser diabaikan.
2. Buat pesanan di dalam `DB::transaction()` dengan `lockForUpdate()` pada stok varian; stok direservasi dan dilepas otomatis jika pembayaran expire/gagal.
3. `order_items` menyimpan snapshot nama, varian, dan harga saat dibeli.
4. Webhook: verifikasi `signature_key` (SHA512 dari order_id + status_code + gross_amount + server_key) dengan `hash_equals`, lalu cek ulang status ke API Midtrans sebelum mengubah pesanan.
5. `gross_amount` harus sama persis dengan total pesanan.
6. Idempoten: setiap notifikasi dicatat di `payment_events`; notifikasi ganda tidak boleh berefek ganda.
7. Status hanya boleh maju sesuai state machine (`pending_payment → paid → processing → shipped → completed`, cabang `expired`/`cancelled`/`refunded`).
8. Redirect "finish" dari Midtrans bukan bukti bayar.
9. Server key hanya di `.env`. Jangan commit `.env`, jangan kirim key ke frontend.
10. Setiap perubahan di alur checkout/pembayaran wajib disertai test (signature salah, jumlah beda, webhook ganda, expire, stok habis).

## Gaya kode

- PSR-12 via Pint, `declare(strict_types=1);` di file PHP baru.
- Type hint dan return type lengkap; hindari `mixed` tanpa alasan.
- Nama jelas dalam bahasa Inggris untuk kode; teks tampilan dalam Bahasa Indonesia lewat file lang bila memungkinkan.
- Komentar hanya untuk menjelaskan *kenapa*.
- Jangan tinggalkan `dd()`, `dump()`, atau `ray()`.

## Kerja bersama

- Satu tahap di `PLAN.md` = satu branch = satu pull request.
- Kalau mengubah arah atau keputusan, perbarui `PLAN.md` di commit yang sama.
