# Plan Website Neoskara

> Sumber kebenaran (source of truth) untuk pengembangan website Neoskara.
> Simpan di root `D:\neoskara\PLAN.md` supaya Claude di proyek ini dan Claude di VS Code mengikuti rencana yang sama.
> Bagian bertanda **[KEPUTUSAN]** masih menunggu persetujuan Hanif.

Status: draf v0.4 · 2026-12-28 · Tahap 0–2 selesai

---

## 1. Ringkasan

Neoskara adalah **brand pakaian**. Websitenya adalah **toko online (e-commerce)** milik brand sendiri: katalog koleksi, keranjang, checkout, pembayaran lewat payment gateway, dan panel admin untuk mengelola produk dan pesanan.

Prinsip utama:
1. **Benar dulu, baru cepat.** Terutama di alur uang: harga, stok, pesanan, dan pembayaran.
2. **Clean code & maintainable.** Logika bisnis terpisah dari tampilan, mudah dites.
3. **Aman sejak awal.** Versi software yang masih didukung keamanan, dependensi selalu diaudit.

## 2. Referensi dan yang kita ambil

| Referensi | Yang kita tiru |
|---|---|
| [Uniqlo ID](https://www.uniqlo.com/id/en/) | Navigasi kategori yang jelas, filter produk (ukuran, warna, harga), halaman produk dengan pilihan warna/ukuran yang rapi, panduan ukuran, info stok |
| [Hishiro](https://hishiro.store/id) | Nuansa brand lokal: hero banner koleksi, "Latest Drop", koleksi bernama (mis. Momohana), Look Book, Happy Customers, label *Habis* untuk varian sold out, panel "ditambahkan ke keranjang" (lihat keranjang / checkout / lanjut belanja), newsletter, link Instagram/TikTok/WhatsApp, halaman kebijakan (refund, pengiriman) |

## 3. Tech stack (versi diverifikasi 23 Okt 2026)

| Komponen | Versi | Catatan |
|---|---|---|
| PHP | **8.5** (patch terbaru, saat ini 8.5.12) | Versi stabil terbaru; active support sampai 31 Des 2027, security sampai 31 Des 2029. Selalu update ke patch terbaru. |
| Laravel | **13.x** | Rilis 17 Mar 2026, butuh PHP ≥ 8.3, security fix sampai 17 Mar 2028 |
| Livewire | **4.x** (≥ 4.2) | 4.2 menambah dukungan Laravel 13 dan beberapa hardening keamanan |
| Database | MySQL 8.4 LTS atau PostgreSQL 17 **[KEPUTUSAN]** | Wajib mendukung transaksi & row locking |
| Frontend | Blade + Livewire 4 + Alpine.js + Tailwind CSS 4, Vite | |
| Queue & cache | Redis | Untuk webhook, email, dan pekerjaan berat |
| Testing & kualitas | Pest, Larastan (PHPStan) level tinggi, Laravel Pint, `composer audit` | Wajib lolos di CI |
| Payment gateway | **Midtrans (Snap)** | Hanya biaya per transaksi sukses (QRIS 0,7%, VA Rp4.000, kartu 2,9% + Rp2.000, + PPN 11% atas biaya). Lihat bagian 7 |
| Ongkir | RajaOngkir/Komerce atau Biteship **[KEPUTUSAN]** | |

Sumber versi: [Laravel 13 release notes](https://laravel.com/docs/13.x/releases.md), [PHP supported versions](https://www.php.net/supported-versions), [Livewire v4.2.0](https://laravel-news.com/livewire-v4-2-0).

## 4. Fitur

### Pengunjung / pembeli
- Beranda: hero banner koleksi, Latest Drop, koleksi pilihan, Look Book singkat, testimoni, newsletter
- Katalog: per kategori & koleksi, filter (ukuran, warna, harga), urutkan, pencarian
- Halaman produk: galeri foto per warna, pilih warna & ukuran, stok per varian, panduan ukuran, label *Habis*
- Keranjang (tamu boleh), checkout: alamat, ongkir, voucher (tahap lanjut), pembayaran
- Akun: daftar/masuk, riwayat pesanan, status pesanan & resi, alamat tersimpan
- Halaman statis: Tentang, Look Book, Happy Customers, Kebijakan (refund, pengiriman, privasi), Kontak/WhatsApp

### Admin
- Kelola produk, varian (warna × ukuran), stok, harga, foto, koleksi, kategori
- Kelola pesanan: ubah status, input resi, lihat log pembayaran
- Laporan penjualan sederhana
- Akses admin dengan peran (role) & 2FA
- **Editor halaman ala Google Sites** (permintaan Hanif, 22 Des 2026): semua isi halaman bisa diubah dari admin, yaitu teks, foto, tautan, posisi/titik fokus foto, sisi foto (kiri/kanan), urutan blok, serta menambah dan menyembunyikan blok. Beranda sudah disusun dari blok di `app/Support/HomeContent.php` dengan bentuk data yang siap dipindah ke database.

## 5. Arsitektur kode

Prinsip: **Livewire hanya untuk tampilan & interaksi. Logika bisnis ada di Action/Service yang bisa dites tanpa UI.**

```
app/
├─ Actions/              # satu kelas = satu aksi bisnis
│  ├─ Cart/              # AddToCart, UpdateCartItem, RemoveCartItem
│  ├─ Checkout/          # PlaceOrder, CalculateShipping
│  └─ Payment/           # CreatePayment, HandlePaymentNotification
├─ Enums/                # OrderStatus, PaymentStatus, Size, ...
├─ Models/
├─ Payments/             # integrasi gateway di balik interface
│  ├─ PaymentGateway.php        # interface
│  └─ Midtrans/                 # implementasi Midtrans
├─ Support/Money.php     # value object uang (integer rupiah)
├─ Livewire/             # komponen halaman & UI
├─ Http/Controllers/Webhooks/   # endpoint notifikasi pembayaran
└─ Policies/
resources/views/
├─ components/           # Blade components: button, card, price, badge
├─ layouts/
└─ livewire/
tests/
├─ Feature/              # alur: checkout, webhook, admin
└─ Unit/                 # Actions, Money, state machine status
```

Aturan clean code:
1. Komponen Livewire tipis; panggil Action, jangan menulis query/logika bisnis di dalamnya.
2. Status pakai **Enum**, bukan string bebas.
3. Uang disimpan sebagai **integer rupiah** (`unsignedBigInteger`), tidak pernah float.
4. Validasi lewat Form Object / Form Request; jangan percaya input dari browser.
5. Penamaan konsisten (PSR-12 via Pint), Larastan tanpa error, tanpa `dd()` tertinggal.
6. Setiap Action penting punya test.

## 6. Data model (inti)

- `users`, `addresses`
- `categories`, `collections`, `products`, `product_images`
- `product_variants` (product_id, color, size, sku unik, price, stock)
- `carts`, `cart_items` (variant_id, qty)
- `orders` (nomor unik, user_id/null, snapshot alamat, subtotal, ongkir, diskon, total, status)
- `order_items` (**snapshot** nama, varian, harga saat dibeli, qty)
- `payments` (order_id, gateway, reference, amount, status, raw payload terakhir)
- `payment_events` (log setiap notifikasi webhook, untuk audit & idempotensi)
- `shipments` (kurir, layanan, ongkir, resi)

Status pesanan (state machine, transisi dibatasi):
`pending_payment → paid → processing → shipped → completed`, cabang `expired` / `cancelled` / `refunded`.

## 7. Payment gateway: aturan wajib

Bagian paling kritis. Semua poin di bawah wajib ada sebelum go-live.

1. **Harga dihitung di server.** Total = harga varian dari DB × qty + ongkir dari API − diskon valid. Angka dari browser diabaikan.
2. **Pesanan dibuat dalam DB transaction** dengan `lockForUpdate()` pada stok varian, supaya dua pembeli tidak membeli stok terakhir yang sama.
3. **Stok direservasi** saat pesanan dibuat, dilepas kembali otomatis jika pembayaran kedaluwarsa/gagal (job terjadwal).
4. **Webhook diverifikasi.** Cek `signature_key` = SHA512(order_id + status_code + gross_amount + server_key), dibandingkan dengan `hash_equals`. Gagal verifikasi → tolak & catat.
5. **Cek ulang status ke API gateway** sebelum menandai pesanan `paid` (jangan hanya percaya isi webhook).
6. **Cocokkan jumlah**: `gross_amount` dari gateway harus sama persis dengan total pesanan.
7. **Idempoten.** Webhook yang sama bisa datang berkali-kali; proses berdasarkan `payment_events` dan status saat ini, tanpa efek ganda.
8. **Transisi status hanya maju** sesuai state machine (pesanan `paid` tidak bisa kembali ke `pending`).
9. Halaman "terima kasih" setelah redirect **bukan bukti bayar**; status hanya berubah lewat webhook + cek API.
10. Server key/secret hanya di `.env`, tidak pernah dikirim ke browser atau ke Git.
11. Endpoint webhook: tanpa CSRF (dikecualikan khusus route itu), dengan rate limit dan log.
12. **Test otomatis** untuk: signature salah, jumlah tidak cocok, webhook ganda, pembayaran kedaluwarsa, stok habis saat checkout.
13. Uji penuh di **sandbox** sebelum memakai kunci production.

## 8. Keamanan umum

- PHP, Laravel, Livewire, dan paket lain selalu di versi yang masih didukung; `composer audit` & `npm audit` di CI.
- HTTPS wajib, cookie `secure` & `httponly`, header keamanan (CSP, HSTS).
- Rate limit pada login, checkout, dan webhook.
- Admin dengan 2FA dan Policy di setiap aksi.
- Upload gambar divalidasi (tipe, ukuran) dan disimpan di luar folder publik eksekusi.
- `APP_DEBUG=false` di production; error dikirim ke log/monitoring, bukan ke layar.
- Backup database harian.

## 9. Tahapan kerja

| Tahap | Isi | Hasil |
|---|---|---|
| 0. Fondasi | Tinjau kode yang ada di D:\neoskara, pastikan PHP 8.5 + Laravel 13 + Livewire 4, pasang Pint, Larastan, Pest, `CLAUDE.md`, `README.md`, Git + GitHub | Proyek bersih & siap dikerjakan bersama |
| 1. Desain dasar | Tema warna & font brand, layout, Navbar, Footer, komponen Blade dasar | Kerangka tampilan |
| 2. Katalog ✅ | Model produk/varian/koleksi, seeder, halaman katalog + filter, halaman produk | Bisa melihat produk (selesai 28 Des 2026, lihat bagian 12) |
| 3. Admin produk | CRUD produk, varian, stok, foto | Produk bisa dikelola |
| 4. Keranjang & akun | Keranjang (tamu & login), autentikasi, alamat | Siap checkout |
| 5. Checkout & ongkir | PlaceOrder dengan reservasi stok, integrasi ongkir | Pesanan tercipta dengan benar |
| 6. Payment gateway | Integrasi sandbox, webhook aman, state machine, semua test bagian 7 | Pembayaran berjalan benar |
| 7. Admin pesanan & notifikasi | Kelola pesanan, resi, email status | Operasional toko |
| 8. Polish & SEO | Halaman statis, Look Book, metadata, sitemap, performa gambar, cek mobile | Siap rilis |
| 9. Go-live | Server/hosting, kunci production, backup, monitoring | Toko online |

## 10. Cara kerja bersama (proyek ini ↔ VS Code)

- `PLAN.md` dan `CLAUDE.md` di root folder adalah acuan bersama; perubahan arah dicatat di sini.
- Pakai Git + GitHub: satu tahap = satu branch = satu pull request, di-review sebelum merge.
- Hindari mengedit file yang sama dari dua tempat bersamaan.

## 11. Keputusan yang masih terbuka

1. ~~Payment gateway~~ → **Midtrans** (diputuskan 23 Okt 2026)
2. Database: MySQL atau PostgreSQL?
3. Penyedia ongkir: RajaOngkir/Komerce atau Biteship?
4. Hosting production (VPS, Laravel Cloud, Forge, dll.)?
5. ~~Logo, warna, dan font brand Neoskara~~ → **Tema gelap dari desain [neoskara-ui](https://github.com/HanifAuliya/neoskara-ui)** (22 Des 2026): latar `#0b0b0c`, teks `#f1ece4`, aksen merah logo `#e0301e`, oranye `#f39a2b`; font Archivo (condensed) + Cinzel untuk kampanye, disimpan lokal lewat paket npm Fontsource (tanpa CDN). Logo asli di `public/images/brand/`. Token tetap di `@theme` `resources/css/app.css`.

## 12. Catatan Tahap 2 (Katalog, 28 Des 2026)

Route: `/shop`, `/kategori/{slug}`, `/koleksi/{slug}` (satu komponen `App\Livewire\Pages\Shop`), `/produk/{slug}` (`ProductShow`). Logika query di `app/Actions/Catalog/` (`SearchProducts` + `ProductFilter`, `GetFilterOptions`, `GetProductDetail`, `GetRelatedProducts`, `GetLatestProducts`). Data contoh di `database/seeders/CatalogSeeder.php` menggantikan `App\Support\DummyCatalog` (dihapus).

Keputusan:
1. **Produk tampil** jika `is_active` dan `published_at <= now()` (scope `Product::active()`); selain itu 404.
2. **Filter di query string** dengan nama Indonesia: `q`, `ukuran[]`, `warna[]` (slug warna), `min`, `max`, `sort` (`terbaru`, `harga-naik`, `harga-turun`). Input dibersihkan di `ProductFilter::fromInput()`.
3. Filter ukuran/warna/harga harus dipenuhi **satu varian yang sama**; saat menyaring ukuran, varian **stok 0 tidak dihitung**.
4. Urutan harga memakai **harga varian termurah**; kartu produk menampilkan harga itu dan harga coret varian tersebut.
5. Pilihan filter (warna/ukuran) hanya yang dipakai produk aktif di halaman itu.
6. Kategori induk ikut menampilkan produk sub-kategorinya.
7. Kolom tambahan di luar rancangan awal: `products.badge`, `collections.banner_alt/banner_focus`, `colors.slug/sort_order`, `product_images.focus`, `size_charts.waist_cm` (lihat `docs/database.md`).
8. Pilihan warna & ukuran di halaman produk diurus Alpine; tombol keranjang nonaktif ("segera hadir") sampai Tahap 4.
9. Lazy loading Eloquent dimatikan di luar production (`Model::preventLazyLoading`) supaya N+1 ketahuan di test.
10. Link #SaveBorneo di navbar/footer masih menunjuk slug `saveborneo`; nanti diambil dari koleksi unggulan lewat CMS.

Keputusan Hanif (28 Des 2026): harga, harga coret, stok, bahan, dan size chart **diatur belakangan** lewat admin (Tahap 3); data seeder tetap contoh. **Warna lain akan ditambah** karena ada baju warna lain, juga lewat admin bersama fotonya (struktur `colors` + `product_images.color_id` sudah siap). Nama kategori dan ukuran mengikuti seeder sampai diubah.
