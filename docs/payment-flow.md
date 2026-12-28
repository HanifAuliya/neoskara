# Alur Pembayaran Midtrans — Neoskara

Status: draf v0.1 · 2026-10-23 · acuan Tahap 5–6 (lihat `PLAN.md` bagian 7 dan `docs/database.md`).

Produk Midtrans: **Snap** (popup pembayaran: QRIS, VA, e-wallet, kartu).
Referensi: [Handle Notifications](https://docs.midtrans.com/reference/handle-notifications), [Get Transaction Status](https://docs.midtrans.com/reference/get-transaction-status). Cek ulang URL & format di dokumentasi resmi saat implementasi.

## 1. Gambaran alur

```
Pembeli          Livewire Checkout        Server (Actions)              Midtrans
   │  klik Bayar        │                        │                          │
   │──────────────────▶│ PlaceOrder ───────────▶│ transaksi DB:             │
   │                    │                        │  - lock & kurangi stok   │
   │                    │                        │  - hitung total di server│
   │                    │                        │  - buat order + payment  │
   │                    │                        │ CreatePayment ──────────▶│ POST /snap/v1/transactions
   │                    │◀── snap_token ─────────│◀──────── token ──────────│
   │◀── popup Snap ─────│                        │                          │
   │──────────────── bayar di popup ──────────────────────────────────────▶│
   │                    │                        │◀── POST webhook ─────────│ (notification URL)
   │                    │                        │ HandlePaymentNotification│
   │                    │                        │  1. verifikasi signature │
   │                    │                        │  2. GET status ─────────▶│ /v2/{order_id}/status
   │                    │                        │  3. cocokkan jumlah      │
   │                    │                        │  4. transisi status      │
   │◀── redirect finish ─────────────────────────│ halaman status pesanan   │
```

Halaman "finish" hanya **menampilkan** status dari database. Tidak pernah mengubah status.

## 2. PlaceOrder (Tahap 5)

Di dalam satu `DB::transaction()`:

1. Ambil item keranjang. Ambil varian dengan `lockForUpdate()`, **urutkan berdasarkan id** supaya tidak deadlock.
2. Untuk tiap item: varian aktif? `stock >= quantity`? Kalau tidak, batalkan seluruh transaksi dan tampilkan pesan "stok tidak cukup" per item.
3. Hitung `subtotal_amount` dari `variant.price` di DB, ongkir dari API ongkir (dipanggil **sebelum** transaksi, hasilnya divalidasi ulang dengan pilihan kurir yang tersimpan), diskon dari voucher yang divalidasi server.
4. Kurangi `stock` (reservasi), set `stock_reserved_until = now() + 24 jam` (samakan dengan `expiry` Snap).
5. Buat `orders` (status `pending_payment`), `order_items` (snapshot), `order_status_histories`.
6. Kosongkan keranjang.

Setelah transaksi commit: panggil `CreatePayment`. Kalau Midtrans gagal dihubungi, pesanan tetap ada dan pembeli bisa klik "Bayar lagi" (membuat token baru untuk pesanan yang sama selama belum expire).

## 3. CreatePayment

Request ke Snap memakai data dari DB saja:

- `transaction_details.order_id` = `orders.number`
- `transaction_details.gross_amount` = `orders.total_amount`
- `item_details`: tiap order_item + baris ongkir + baris diskon (nilai negatif). **Jumlah item_details harus sama dengan gross_amount**, kalau tidak Midtrans menolak. Ada test untuk ini.
- `customer_details`: nama, email, telepon
- `expiry`: sama dengan `stock_reserved_until`
- `callbacks.finish`: URL halaman status pesanan

Simpan `snap_token` dan `expires_at` di `payments`. Server key hanya dari `config('services.midtrans.server_key')` yang membaca `.env`.

## 4. HandlePaymentNotification (Tahap 6)

Route: `POST /webhooks/midtrans`, dikecualikan dari CSRF **hanya route ini**, diberi rate limit, tanpa session.

Urutan wajib:

1. **Catat** payload ke `payment_events` (selalu, apa pun hasilnya).
2. **Verifikasi signature**:
   `hash('sha512', $order_id . $status_code . $gross_amount . $serverKey)` dibandingkan dengan `signature_key` memakai `hash_equals()`. Pakai string **apa adanya** dari payload (termasuk `"150000.00"`). Gagal → `result = rejected_signature`, balas 403, stop.
3. **Cari pesanan** dari `order_id`. Tidak ada → `result = unknown_order`, balas 200 (supaya Midtrans tidak mengulang terus), kirim alert ke log.
4. **Cek ulang status ke API**: `GET https://api.sandbox.midtrans.com/v2/{order_id}/status` (production: `api.midtrans.com`), auth Basic `server_key:`. Selanjutnya **pakai data dari API**, bukan dari webhook.
5. **Cocokkan jumlah**: `gross_amount` dari API (dikonversi ke integer rupiah dengan aman, bukan float) harus sama dengan `orders.total_amount`. Beda → `result = amount_mismatch`, pesanan **tidak** ditandai lunas, alert admin.
6. **Petakan status** (dalam `DB::transaction()` dengan `lockForUpdate()` pada order):

| transaction_status (API) | fraud_status | Aksi |
|---|---|---|
| `settlement` | – | `paid` |
| `capture` | `accept` | `paid` |
| `capture` | `challenge`/`deny` | tetap `pending_payment`, alert admin |
| `pending` | – | tidak ada perubahan |
| `expire`, `cancel`, `deny`, `failure` | – | `expired`/`cancelled` + **kembalikan stok** |
| `refund`, `partial_refund` | – | `refunded` (proses refund dimulai dari admin) |

7. **Idempoten & hanya maju**: kalau status pesanan sekarang sudah sama atau lebih jauh (mis. sudah `paid`, datang notifikasi `pending` telat), jangan ubah apa-apa → `result = ignored_duplicate` / `ignored_out_of_order`.
8. Tulis `order_status_histories`, set `paid_at`, kirim email konfirmasi **lewat queue** (setelah commit).
9. Balas **200** secepatnya (target < 5 detik). Pekerjaan berat (email, notifikasi admin) masuk queue.

Kalau terjadi error tak terduga, balas 500 supaya Midtrans mengirim ulang; karena langkah 7, pengiriman ulang aman.

## 5. Pelepasan stok otomatis

Sudah dibuat di Tahap 5 sebagai `neoskara:release-expired-orders` (tiap 5 menit) + `App\Actions\Checkout\ReleaseOrderStock`, **tanpa** cek API karena belum ada pembayaran. Tahap 6 menambahkan cek API di bawah ini sebelum `ReleaseOrderStock`.


Job terjadwal tiap 5 menit `ReleaseExpiredReservations`:
- Cari order `pending_payment` dengan `stock_reserved_until < now()`.
- Untuk tiap order: **cek status ke API Midtrans dulu** (bisa saja webhook terlambat dan sebenarnya sudah dibayar).
- Jika memang belum dibayar: dalam transaksi, kembalikan stok, status `expired`.

## 6. Test wajib (Pest, HTTP Midtrans di-fake)

| Skenario | Hasil yang diharapkan |
|---|---|
| Signature salah | 403, order tidak berubah, event tercatat `rejected_signature` |
| Signature benar, settlement, jumlah cocok | order `paid`, `paid_at` terisi, email di-queue |
| Jumlah dari API berbeda | order tetap `pending_payment`, `amount_mismatch` |
| Webhook settlement dikirim 2× | hanya satu perubahan status & satu email |
| `pending` datang setelah `settlement` | diabaikan, tetap `paid` |
| `expire` | order `expired`, stok kembali tepat |
| Dua pembeli checkout stok terakhir bersamaan | satu berhasil, satu ditolak, stok tidak minus |
| Harga diubah di browser | total tetap dari DB |
| item_details ≠ gross_amount | gagal di test sebelum sampai Midtrans |
| Job expire, tapi API bilang settlement | order jadi `paid`, stok tidak dikembalikan |

## 7. Konfigurasi

`.env` (jangan di-commit):
```
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
```
`config/services.php` → `midtrans.server_key`, `midtrans.client_key`, `midtrans.is_production`.
Client key boleh dipakai di frontend (untuk script Snap); server key **tidak pernah**.

Di dashboard Midtrans: isi **Payment Notification URL** = `https://<domain>/webhooks/midtrans`. Untuk uji lokal pakai tunnel (mis. ngrok/Expose) ke `neoskara.test`.

## 8. Checklist sebelum go-live

- [ ] Semua test bagian 6 hijau
- [ ] Uji manual di sandbox: QRIS, VA, kartu (sukses, gagal, expire)
- [ ] Kunci production terpisah, hanya di server
- [ ] `APP_DEBUG=false`, HTTPS aktif, Notification URL production benar
- [ ] Monitoring log `payment_events` dengan `result` selain `applied`
