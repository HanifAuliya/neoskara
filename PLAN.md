# Plan Website Neoskara

> Sumber kebenaran (source of truth) untuk pengembangan website Neoskara.
> Simpan di root `D:\neoskara\PLAN.md` supaya Claude di proyek ini dan Claude di VS Code mengikuti rencana yang sama.
> Bagian bertanda **[KEPUTUSAN]** masih menunggu persetujuan Hanif.

Status: draf v1.2 · 2026-12-31 · Tahap 0–5 dan 7 selesai (checkout + ongkir Biteship; kelola pesanan + email status). Tahap 6 (Midtrans) belum; status Dibayar sementara diisi manual admin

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
| Queue & cache | Database (`QUEUE_CONNECTION=database`, `CACHE_STORE=database`) | Hosting bersama tidak punya Redis/daemon; antrean dijalankan cron `schedule:run` tiap menit (bagian 14). Redis bisa dipakai lagi kalau pindah ke VPS. |
| Testing & kualitas | Pest, Larastan (PHPStan) level tinggi, Laravel Pint, `composer audit` | Wajib lolos di CI |
| Payment gateway | **Midtrans (Snap)** | Hanya biaya per transaksi sukses (QRIS 0,7%, VA Rp4.000, kartu 2,9% + Rp2.000, + PPN 11% atas biaya). Lihat bagian 7 |
| Ongkir | **Biteship** (diputuskan Hanif 28 Des 2026) | Cek ongkir + cari wilayah lewat API, bayar per pemakaian dari kuota/saldo. Lihat bagian 18 |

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
- Pelanggan, daftar email (ekspor CSV), dan kampanye email promo (Tahap 3b, bagian 14)
- Akses admin dengan peran (role) & 2FA
- **Editor halaman ala Google Sites** (permintaan Hanif, 22 Des 2026): semua isi halaman bisa diubah dari admin, yaitu teks, foto, tautan, posisi/titik fokus foto, sisi foto (kiri/kanan), urutan blok, serta menambah dan menyembunyikan blok. Beranda sudah bisa diatur lewat `/admin/beranda` (Tahap 3, lihat bagian 13); halaman lain menyusul.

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
| 3. Admin produk | CRUD produk, varian, stok, foto; editor beranda | Produk & beranda bisa dikelola (selesai 28 Des 2026, lihat bagian 13) |
| 3b. Akun & email ✅ | Akun pembeli (daftar, masuk, verifikasi, reset, akun saya), daftar email double opt-in, kampanye email dari CMS | Pembeli punya akun, toko bisa kirim promo (selesai 28 Des 2026, lihat bagian 14) |
| 3e. Dasbor analisis ✅ | Analitik kunjungan buatan sendiri tanpa cookie, dasbor `/admin/analisis`, UTM di email kampanye | Toko tahu halaman/produk/sumber yang ramai (28 Des 2026, lihat bagian 15) |
| 4. Keranjang & alamat ✅ | Keranjang (tamu & login), alamat tersimpan, riwayat pesanan di akun (autentikasi sudah di Tahap 3b) | Siap checkout (28 Des 2026, lihat bagian 16) |
| 4b. Masuk Google & kode email ✅ | Halaman masuk baru: Google atau kode 6 angka lewat email, akun dibuat otomatis; masuk dengan password tetap ada | Masuk lebih cepat tanpa password (28 Des 2026, lihat bagian 17) |
| 5. Checkout & ongkir | PlaceOrder dengan reservasi stok, integrasi ongkir | Pesanan tercipta dengan benar (selesai 28 Des 2026, ongkir Biteship; lihat bagian 18) |
| 6. Payment gateway | Integrasi sandbox, webhook aman, state machine, semua test bagian 7 | Pembayaran berjalan benar |
| 7. Admin pesanan & notifikasi ✅ | Kelola pesanan, resi, email status | Operasional toko (31 Des 2026, lihat bagian 21; dikerjakan sebelum Tahap 6) |
| 8. Polish & SEO | Halaman statis, Look Book, metadata, sitemap, performa gambar, cek mobile | Siap rilis |
| 9. Go-live | Server/hosting, kunci production, backup, monitoring | Toko online |

## 10. Cara kerja bersama (proyek ini ↔ VS Code)

- `PLAN.md` dan `CLAUDE.md` di root folder adalah acuan bersama; perubahan arah dicatat di sini.
- Pakai Git + GitHub: satu tahap = satu branch = satu pull request, di-review sebelum merge.
- Hindari mengedit file yang sama dari dua tempat bersamaan.

## 11. Keputusan yang masih terbuka

1. ~~Payment gateway~~ → **Midtrans** (diputuskan 23 Okt 2026)
2. Database: MySQL atau PostgreSQL?
3. ~~Penyedia ongkir~~ → **Biteship** (diputuskan Hanif 28 Des 2026; bagian 18)
4. Hosting production → **Hostinger shared hosting** (arah dari Tahap 3b): tanpa daemon, antrean & jadwal lewat satu cron (bagian 14). Perlu dicek ulang sebelum go-live: versi PHP 8.5 tersedia, batas kirim email per hari, dan `proc_open`/`exec` untuk `schedule:run`.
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
8. Pilihan warna & ukuran di halaman produk diurus Alpine; tombol keranjang nonaktif ("segera hadir") sampai Tahap 4 (sekarang aktif, lihat bagian 16).
9. Lazy loading Eloquent dimatikan di luar production (`Model::preventLazyLoading`) supaya N+1 ketahuan di test.
10. Link #SaveBorneo di navbar/footer masih menunjuk slug `saveborneo`; nanti diambil dari koleksi unggulan lewat CMS.

Keputusan Hanif (28 Des 2026): harga, harga coret, stok, bahan, dan size chart **diatur belakangan** lewat admin (Tahap 3); data seeder tetap contoh. **Warna lain akan ditambah** karena ada baju warna lain, juga lewat admin bersama fotonya (struktur `colors` + `product_images.color_id` sudah siap). Nama kategori dan ukuran mengikuti seeder sampai diubah.

## 13. Catatan Tahap 3 (CMS admin, bagian pertama, 28 Des 2026)

CMS dibangun sendiri dengan Livewire 4 + tema gelap (tanpa Filament). Route di `routes/admin.php`:

| Route | Halaman |
|---|---|
| `GET /admin/login` | Login admin (tamu saja) |
| `POST /admin/logout` | Keluar |
| `GET /admin` | Dasbor: jumlah produk, varian habis/menipis, kategori, koleksi |
| `GET /admin/produk` | Daftar produk: cari nama/slug/SKU, filter kategori & status, tampilkan/sembunyikan, hapus, pulihkan |
| `GET /admin/produk/baru`, `/admin/produk/{id}` | Form produk: info, varian, warna baru, foto per warna, size chart |
| `GET /admin/kategori` | Kategori induk/sub, tambah/ubah/hapus |
| `GET /admin/koleksi`, `/admin/koleksi/baru`, `/admin/koleksi/{id}` | Koleksi + banner (alt, titik fokus) |

Membuat akun admin: `php artisan neoskara:make-admin` (email & nama boleh lewat `--email=`/`--name=`; password selalu lewat prompt, min. 12 karakter berisi huruf dan angka). Akun yang sudah ada bisa dijadikan admin setelah konfirmasi.

Keputusan:
1. **Satu peran dulu**: kolom `users.is_admin` (tidak fillable). Gate `access-admin` di semua route `/admin` (middleware `auth` + `can:access-admin`, yang juga dijalankan ulang Livewire di setiap request update), dan setiap aksi dicek lagi lewat Policy (`ProductPolicy`, `CategoryPolicy`, `CollectionPolicy`, `ColorPolicy`, turunan `AdminOnlyPolicy`).
2. **Login admin** di `App\Actions\Admin\Auth\LoginAdmin`: hanya akun `is_admin`; akun non-admin mendapat pesan yang sama dengan password salah. Rate limit 5 percobaan/menit per email+IP dan 20/menit per IP. Session di-regenerate setelah login. Tamu yang membuka `/admin/*` diarahkan ke `/admin/login` (sampai login pembeli ada di Tahap 4).
3. **2FA admin** dibuat 31 Des 2026 (TOTP + kode cadangan, wajib untuk semua admin), lihat bagian 22.
4. **Status tampil produk** diturunkan lewat enum `ProductStatus` (aktif, terjadwal, nonaktif, terhapus). Mengaktifkan produk tanpa tanggal terbit = terbit sekarang; tanggal mendatang = terjadwal.
5. **Hapus produk = soft delete** (bisa dipulihkan dari filter "Terhapus"); tidak ada hapus permanen dari CMS supaya pesanan nanti tetap bisa merujuk produk/varian.
6. **Varian**: warna × ukuran varian yang sudah tersimpan tidak bisa diubah (selalu dibaca ulang dari DB); untuk kombinasi lain admin menambah baris. Varian yang dibuang di-soft delete, dan kalau kombinasinya ditambah lagi, varian lama dipulihkan. SKU unik di seluruh tabel (termasuk yang terhapus), disimpan huruf besar, boleh ditukar antar-varian produk yang sama. Tombol "Buat varian" mengisi kombinasi warna × ukuran terpilih dengan harga dasar.
7. **Uang** divalidasi `integer` (tanpa titik/koma desimal), 0 sampai Rp100.000.000, lalu di-cast ke `int` sebelum masuk Action. Harga coret harus lebih tinggi dari harga jual.
8. **Warna baru** bisa dibuat langsung dari form produk (nama, slug, kode warna hex).
9. **Foto**: diunggah setelah produk tersimpan, ke disk `public` di `uploads/products/{id}/` dengan nama acak. Hanya JPG/PNG/WebP (SVG & GIF ditolak), maks. 5 MB dan 8000 px per sisi, maks. 10 foto sekali unggah. Foto bisa diatur per warna, diurutkan (geser dalam grup warna yang sama), diberi alt, dan diberi titik fokus dengan mengklik foto (komponen `x-admin.focus-picker`, nilai `X% Y%` lewat `ImageFocus`). Menghapus foto ikut menghapus berkas unggahan; aset bawaan di `public/images` tidak pernah dihapus. URL dibentuk `App\Support\PublicImage`. Butuh `php artisan storage:link` sekali di setiap mesin/server.
10. **Size chart per produk**: kolom baru `size_charts.product_id`; kalau produk punya size chart sendiri, halaman produk memakainya, kalau tidak memakai size chart kategori. Size chart kategori belum punya halaman edit sendiri (masih dari seeder).
11. **Kategori** dibatasi dua tingkat (induk → sub). Kategori yang masih dipakai produk (termasuk yang terhapus) atau masih punya sub tidak bisa dihapus.
12. **Koleksi**: banner diunggah ke `uploads/collections/`, banner lama dihapus saat diganti/dihapus; alt wajib kalau ada banner. Produk dimasukkan ke koleksi dari form produk. Menghapus koleksi tidak menghapus produknya.
13. **Zona waktu WITA** (keputusan Hanif, 28 Des 2026): `config('app.timezone')` = `Asia/Makassar` (bisa diubah lewat `APP_TIMEZONE`), karena toko di Barabai, Kalsel (UTC+8). Tanggal terbit/rilis yang diketik di CMS dibaca dan ditampilkan dalam WITA, dan disimpan di database dalam WITA juga. Data lama yang dibuat saat aplikasi masih UTC bergeser 8 jam saat dibaca; di lokal cukup jalankan ulang `php artisan db:seed`.
14. Pesan validasi Bahasa Indonesia di `lang/id/validation.php`; teks CMS di `lang/id/admin.php`.

Belum dikerjakan / perlu keputusan Hanif:
- 2FA admin (poin 3), halaman edit size chart kategori, dan kelola ukuran (S–XXL masih dari seeder).
- Foto belum di-resize/konversi otomatis (mis. WebP beberapa ukuran); masuk Tahap 8 (performa gambar).

### Bagian kedua: editor beranda (`/admin/beranda`)

> Poin 15–21 adalah versi pertama editor. Sudah digantikan oleh editor visual di bagian ketiga (poin 22 dst.);
> tabel `home_blocks` dipindah ke `pages` lewat migration.

15. **Blok beranda di tabel `home_blocks`** (`type`, `anchor` unik, `settings` JSON, `content` JSON, `is_visible`, `sort_order`) dengan bentuk data yang sama seperti `HomeContent` dulu. Migration mengisi tabel dengan isi beranda lama (`HomeContent::defaultBlocks()`), jadi tampilan tidak berubah setelah `migrate`.
16. **Skema per jenis blok** di `App\Support\HomeBlockSchema`: daftar isian (teks, paragraf, daftar baris, tautan, foto, daftar foto, daftar kartu/poin). Skema dipakai untuk menyusun form editor, aturan validasi, dan merapikan data sebelum ditampilkan (`normalize`), jadi data yang tidak lengkap tidak membuat beranda error.
17. Editor bisa: ubah teks, tautan, foto (unggah/ganti, alt, keterangan, titik fokus dengan klik), sisi foto kiri/kanan (hero, kampanye, komunitas), anchor; tambah/hapus/urutkan foto dan item kartu/poin; naik/turunkan blok, sembunyikan/tampilkan, tambah blok baru (berisi contoh isi dan tersembunyi dulu), hapus blok.
18. **Keamanan isi**: semua teks di-escape di view. Tautan hanya boleh diawali `/`, `#`, atau `http(s)://` (`javascript:` dan `//host` ditolak). `src` foto hanya `uploads/...` atau `images/...` tanpa `..`. Titik fokus format `X% Y%`.
19. Foto beranda diunggah ke `uploads/home/` saat dipilih, dan baru dipakai setelah klik Simpan. Saat disimpan atau bloknya dihapus, unggahan yang tidak dipakai lagi ikut dihapus. Unggahan yang ditinggal tanpa disimpan masih tersisa sebagai berkas yatim; nanti bisa dibersihkan dengan job terjadwal.
20. Satu jenis blok boleh dipakai lebih dari sekali; id judul diberi akhiran (`products-title-2`) supaya tetap unik.
21. Pengumuman di navbar dan tautan sosial di footer masih di `HomeContent::announcement()`/`socials()` (kode). Nanti dipindah ke pengaturan situs di CMS.

### Bagian ketiga: editor visual ala Google Sites (permintaan Hanif, 28 Des 2026)

Hanif minta semua tampilan situs bisa diatur dari CMS tanpa coding: letak foto & konten, header, footer, dan komponen lain.

| Route | Isi |
|---|---|
| `GET /admin/beranda` | Editor visual beranda |
| `GET /admin/halaman` | Daftar halaman: buat halaman tambahan, ubah judul/slug/meta, hapus |
| `GET /admin/halaman/{id}/editor` | Editor visual halaman tambahan |
| `GET /admin/tampilan/header`, `/admin/tampilan/footer` | Editor visual header & footer (berlaku di semua halaman) |
| `GET /admin/pratinjau/{id}` | Pratinjau draf (dimuat di iframe editor) |
| `GET /halaman/{slug}` | Halaman tambahan untuk pengunjung (hanya versi terbit) |

22. **Semua tampilan = daftar blok di tabel `pages`** (`kind` page/header/footer, `slug`, `title`, `meta_description`, `draft` JSON, `published` JSON, `published_at`). Beranda (`beranda`), header (`_header`), dan footer (`_footer`) adalah baris khusus yang dibuat migration dari isi lama (beranda dari `home_blocks`, header/footer dari navbar & footer yang dulu ditulis di kode, termasuk tautan #SaveBorneo), jadi tampilan tidak berubah. `home_blocks`, `components/navbar` dan `components/footer` dihapus.
23. **Draf & terbit.** Editor hanya mengubah `draft` (disimpan otomatis setiap perubahan yang lolos validasi). Pengunjung hanya melihat `published`. "Terbitkan" menyalin draf ke versi terbit; "Batalkan perubahan" mengembalikan draf ke versi terbit terakhir. Halaman tambahan baru belum tampil (404) sampai diterbitkan. Setiap perubahan draf lewat `ChangeDraft` (baris dikunci `lockForUpdate`, hasil dirapikan `BlockSchema`).
24. **Editor visual**: panel kiri + pratinjau draf di iframe (lebar desktop/tablet/HP). Klik blok atau elemen di pratinjau untuk memilihnya; blok diurutkan dengan drag (`wire:sort` Livewire 4), bisa disembunyikan, diduplikat, dihapus, ditambah di bawah blok terpilih. Pratinjau memakai draf header, footer, dan halaman; tautan dan form di pratinjau tidak dijalankan. Pesan iframe ↔ editor lewat `postMessage` dan hanya diterima dari origin yang sama.
25. **Tata letak & warna per blok dari preset** (`App\Support\BlockLayout`): posisi foto (kiri, kanan, atas, bawah, latar penuh), perataan (kiri/tengah/kanan), lebar (dalam kotak, sempit, penuh), jarak atas/bawah, ukuran judul, garis, warna latar dan teks dari palet tema atau warna bebas. Setiap preset dipetakan ke kelas Tailwind yang ditulis lengkap di kode; satu-satunya nilai bebas adalah warna `#rrggbb` yang divalidasi regex sebelum masuk atribut `style`. Warna teks dipasang lewat variabel `--color-ink` supaya teks redup di dalam blok ikut berubah.
26. **Blok "Bagian bebas"** (`section`): 1–4 kolom (lebar sama / kiri lebar / kanan lebar / pertama lebar, posisi vertikal, jarak). Setiap kolom berisi elemen yang bisa ditambah, dihapus, diduplikat, dan di-drag (juga antarkolom): judul, paragraf, foto (titik fokus, rasio), tombol, jarak/pemisah, daftar produk (terbaru, per kategori, per koleksi), daftar tautan. Setiap elemen punya perataan, warna latar, dan warna teks sendiri.
27. **Paragraf berformat** (tebal, miring, tautan) diedit dengan `contenteditable` dan **disanitasi di server** (`App\Support\RichText`, DOMDocument + daftar putih tag `p/br/strong/em/u/a`; semua atribut dibuang kecuali `href` yang lolos pola tautan; `<script>`, `<style>`, `<iframe>`, `<svg>` dibuang bersama isinya). Disanitasi saat disimpan dan sekali lagi saat ditampilkan.
28. **Header & footer dari blok**: header boleh berisi bar pengumuman (boleh lebih dari satu atau tidak ada), navbar, teks berjalan, Bagian bebas. Navbar: logo (unggah), item menu dengan sub-menu (drag, tampil/sembunyi), ikon cari/akun/keranjang, posisi logo (kiri/tengah), posisi menu (kiri/tengah/kanan), sticky atau tidak, transparan di atas hero. Kalau header tidak punya navbar yang tampil, editor memberi peringatan tapi tetap mengizinkan. Footer: blok logo + kolom tautan (kolom & tautan di-drag; item "daftar kategori" otomatis), baris hak cipta (`{tahun}` diganti tahun berjalan), dan blok lain termasuk Bagian bebas.
29. **Halaman tambahan** `/halaman/{slug}`: slug huruf kecil-angka-tanda hubung (slug khusus `_header`/`_footer`/`beranda` tidak bisa dipakai), judul untuk `<title>`, meta deskripsi. Ditautkan dari navbar/footer; isian tautan di editor punya saran (halaman, kategori, koleksi, anchor beranda).
30. **Foto unggahan** editor masuk `uploads/pages/`. Foto yang tidak dipakai lagi oleh draf maupun versi terbit dihapus otomatis (saat diganti, blok dihapus, terbit, batal, atau halaman dihapus).
31. **Keamanan**: semua route editor & pratinjau butuh admin (`PagePolicy`: hanya halaman tambahan yang bisa dihapus). Validasi di `App\Support\BlockRules` (tautan `/`, `#`, `http(s)://`; preset dari daftar; hex warna; anchor unik per halaman; `src` foto hanya `uploads/` atau `images/`). Unggahan hanya ke lokasi foto yang memang ada di blok.
32. **Tema global** (`/admin/tampilan/tema`, tabel `site_settings` baris `theme`, draf & terbit seperti halaman): 9 warna inti (latar, kartu, teks, teks redup, warna utama, teks di atas warna utama, sorotan, bara, navy) lewat color picker atau hex; warna garis, hover, dan latar gelap dihitung otomatis. Huruf judul/teks/aksen dari font yang dibundel (`@fontsource`: Archivo, Inter, Space Grotesk, Oswald, Playfair Display, Cinzel, huruf sistem), judul huruf besar atau biasa, sudut kolom, bentuk tombol (kotak, halus, bulat, kapsul), gaya tombol utama (isi/garis). Tombol "Kembalikan ke tema bawaan Neoskara".
33. **Cara tema dipasang**: `App\Support\Theme::css()` menulis `:root { --color-…; --font-…; --radius-… }` di `<style>` layout toko, setelah CSS Tailwind. Semua komponen sudah memakai token Tailwind (`bg-surface`, `text-ink`, `bg-accent`, `font-heading`, `rounded-(--radius-button)`), jadi beranda, katalog, produk, header, dan footer ikut berubah. Nilai hanya hex tervalidasi dan pilihan dari daftar, jadi tidak ada CSS bebas. CMS admin tetap memakai tema gelap bawaan.
34. **Cek kontras WCAG**: teks di atas latar & kartu, dan teks tombol di atas warna utama wajib ≥ 4,5:1, kalau tidak tema **tidak bisa diterbitkan** (draf & pratinjau tetap boleh). Teks redup (4,5:1), warna utama dan sorotan di atas latar (3:1, komponen non-teks) hanya diberi peringatan.
35. **Teks toko dari CMS** (baris `texts`): daftar putih di `App\Support\SiteTexts` (judul & deskripsi Shop, teks pencarian kosong, label tombol keranjang/segera hadir/habis, teks newsletter, deskripsi situs, dll.). Middleware `ApplySiteSettings` menimpa kunci `store.*` itu di translator; teks kosong = bawaan dari `lang/id/store.php`. Teks tetap di-escape di view.
36. **Pratinjau tema** bisa berganti halaman (beranda, Shop, produk). Halaman toko memakai draf hanya kalau dibuka admin dengan `?pratinjau=1` (GET); pengunjung dan akun non-admin selalu mendapat versi terbit.

Belum dikerjakan dari permintaan ini:
- Riwayat versi (kembali ke versi terbit sebelum yang terakhir) dan jadwal terbit.
- Unggah font sendiri (sengaja tidak: hanya font yang dibundel supaya tidak memanggil server luar dan berkasnya aman).
- Teks lain di luar daftar putih (mis. label filter, breadcrumb) masih dari file lang.
- Unggahan foto yang ditinggal sebelum tersimpan ke draf bisa jadi berkas yatim; nanti dibersihkan job terjadwal.

## 14. Catatan Tahap 3b (akun pembeli, daftar email, kampanye email, 28 Des 2026)

Tahap ini mengambil bagian **akun** dari rencana Tahap 4. Keranjang, alamat, dan riwayat pesanan tetap di Tahap 4. Dasbor analitik dikerjakan di tahap terpisah (Tahap 3e, lihat bagian 15).

### Route toko

| Route | Halaman |
|---|---|
| `GET /daftar` | Daftar akun (nama, email, password). Tanpa centang promo: di bawah tombol ada pemberitahuan bahwa akun baru ikut menerima email promo (lihat bagian 17 keputusan 8) |
| `GET /masuk`, `POST /keluar` | Masuk / keluar pembeli (sejak Tahap 4b `/masuk` = Google atau kode email, masuk dengan password pindah ke `/masuk/password`, lihat bagian 17) |
| `GET /lupa-password`, `GET /reset-password/{token}` | Lupa & atur ulang password |
| `GET /email/verifikasi`, `GET /email/verifikasi/{id}/{hash}` | Pemberitahuan & tautan verifikasi email |
| `GET /akun` | Akun saya: ubah nama, ganti password, email promo on/off, hapus akun (butuh email terverifikasi) |
| `GET /newsletter/konfirmasi/{token}` + `POST` | Konfirmasi double opt-in (URL bertanda tangan, berlaku 7 hari) |
| `GET /berhenti-langganan/{token}` + `POST` | Berhenti langganan (URL bertanda tangan, tidak kedaluwarsa); `POST` juga melayani one-click RFC 8058 |

### Halaman CMS

| Route | Halaman |
|---|---|
| `GET /admin/pelanggan`, `/admin/pelanggan/{id}` | Daftar akun pembeli (cari, filter verifikasi & email promo), detail (verifikasi, persetujuan + IP, status daftar email) |
| `GET /admin/daftar-email`, `/admin/daftar-email/ekspor` | Daftar email: filter status, cari, berhentikan manual, tambah alamat (tetap double opt-in), ekspor CSV |
| `GET /admin/kampanye`, `/admin/kampanye/baru`, `/admin/kampanye/{id}` | Kampanye email: draf, pratinjau langsung, kirim tes, kirim/jadwalkan dengan konfirmasi, hasil (terkirim/gagal) |

### Keputusan

1. **Satu tabel `users`, satu guard `web`.** Pembeli dan admin dibedakan `is_admin`. Pembeli tidak bisa masuk CMS (gate `access-admin`, sudah dari Tahap 3). Sebaliknya **akun admin ditolak di `/masuk`** (pesan sama dengan password salah) dan tidak dilayani lupa password toko, supaya admin hanya masuk lewat `/admin/login` dan 2FA admin nanti tidak bisa dilewati. Admin tidak bisa menghapus akunnya dari `/akun`. Tamu yang membuka `/admin/*` diarahkan ke `/admin/login`, selain itu ke `/masuk`.
2. **Dibangun sendiri** dengan primitif Laravel (Auth, Password broker, `MustVerifyEmail`, signed URL) dan komponen Livewire di `app/Livewire/Account/`; logika di `app/Actions/Account/` dan `app/Actions/Newsletter/`. Tanpa Breeze/Jetstream/Fortify.
3. **Password pembeli**: `Password::defaults()` min. 10 karakter, huruf + angka, maks. 255; di production ditambah cek kebocoran (`uncompromised()`, Have I Been Pwned dengan k-anonymity). Ganti password dan reset password memutus sesi di perangkat lain; reset tidak langsung login.
4. **Rate limit** (semua di Action): masuk 5/menit per email+IP dan 20/menit per IP; daftar 5 per 10 menit per IP; lupa password 5 per 10 menit per IP (+ broker Laravel 1/menit per akun); simpan password baru 10 per 10 menit per IP; kirim ulang verifikasi 3 per 10 menit per akun; form newsletter 5 per 10 menit per IP + kolom jebakan bot; kirim tes kampanye 20/jam per admin; tautan verifikasi `throttle:6,1`.
5. **Persetujuan promo (UU PDP)**: ~~centang terpisah, opsional, tidak tercentang~~. **Diubah 2026-12-28** (keputusan Hanif, lihat bagian 17 keputusan 8): tanpa centang, setiap akun baru otomatis dicatat setuju dengan pemberitahuan di bawah tombol daftar. Saat daftar dicatat di akun (`marketing_consent_at` + IP). Alamat baru masuk daftar email (`subscribed`, sumber `register`) **setelah email terverifikasi** (listener `AddConsentingCustomerToList` pada event `Verified`), jadi email orang lain yang didaftarkan tanpa izin tidak pernah dikirimi promo. Entri newsletter lama dengan email yang sama dipakai ulang dan dihubungkan ke akun, kecuali alamat itu pernah berhenti berlangganan (tidak didaftarkan ulang diam-diam; `SubscribeNewCustomer`). Halaman akun bisa menyalakan/mematikan langganan; berhenti langganan dari email ikut mengosongkan persetujuan di akun.
6. **Newsletter tanpa akun = double opt-in.** Form di blok newsletter (komponen `newsletter.signup-form`; di pratinjau CMS diganti form tiruan) membuat entri `pending` dan mengirim email konfirmasi. Konfirmasi dan berhenti langganan dilakukan dengan **tombol** di halaman (POST), bukan saat tautan dibuka, supaya pemindai tautan di aplikasi email tidak ikut mengeklik. Jawaban form selalu sama (terdaftar atau belum), supaya tidak bisa dipakai menebak isi daftar. Alamat yang ditambah admin juga tetap `pending` sampai pemiliknya konfirmasi.
7. **Setiap email promo** berisi tautan berhenti langganan bertanda tangan + header `List-Unsubscribe` dan `List-Unsubscribe-Post: List-Unsubscribe=One-Click` (RFC 8058; dibutuhkan Gmail/Yahoo untuk pengirim massal). Route POST `berhenti-langganan/*` dikecualikan dari CSRF karena dikirim klien email; keamanannya dari tanda tangan URL + token acak 48 karakter.
8. **Kampanye hanya ke `subscribed`.** `PrepareCampaignRecipients` mencatat setiap pelanggan `subscribed` di `campaign_recipients` (unique per kampanye) lalu membagi ke job `SendCampaignBatch`. Setiap penerima **diklaim** (`pending → sending`, UPDATE bersyarat) sebelum dikirim, dan status langganan dicek lagi saat kirim (yang berhenti di tengah jalan = `skipped`). Job boleh diulang/dijalankan dua worker tanpa kirim ganda. Gagal SMTP = `failed` + pesan error, tidak dikirim ulang otomatis. Kalau worker mati di tengah email, penerima itu ditandai gagal setelah 15 menit (tidak dikirim ulang, karena bisa jadi sudah keluar) dan batch yang macet dilanjutkan oleh `neoskara:send-scheduled-campaigns`.
9. **State machine kampanye** di enum `CampaignStatus` (`draft → scheduled → sending → sent`, jadwal bisa dibatalkan ke draf). Hanya draf yang bisa diubah/dihapus; yang sudah terkirim jadi riwayat. Kirim ke pelanggan butuh langkah konfirmasi (jumlah penerima + centang). Jadwal kirim diketik dalam **WITA** (`Asia/Makassar`) dan harus di masa depan.
10. **Template email** Blade tulisan tangan (`resources/views/mail/`): tabel + gaya inline, gelap ala brand, logo, lebar 600 px, versi teks biasa, preheader. Dipakai juga untuk verifikasi, reset password, dan konfirmasi newsletter (Bahasa Indonesia, lewat antrean). Isi kampanye = teks biasa (di-escape, paragraf dipisah baris kosong), foto utama opsional (JPG/PNG/WebP maks. 5 MB), maks. 6 produk aktif (foto, harga, harga coret, tautan), tombol (tautan `/...` atau `http(s)://`; `javascript:`, `//host`, `#` ditolak). Pratinjau di CMS memakai template yang sama di iframe `srcdoc` dengan `sandbox` tanpa `allow-scripts`.
11. **Ekspor CSV** mengikuti filter/pencarian yang aktif, UTF-8 + BOM (Excel), dan sel yang diawali `=`, `+`, `-`, `@`, tab, atau CR diberi awalan `'` (cegah formula injection).
12. **Hapus akun** menghapus akun, entri daftar email, riwayat penerima kampanyenya, sesi, dan token reset (hak hapus data UU PDP). Jumlah terkirim di kampanye tetap.
13. **Teks toko dari CMS**: judul & pengantar daftar/masuk/lupa password, teks pilihan promo di halaman akun, pemberitahuan otomatis menerima email promo, catatan privasi, teks verifikasi, judul akun, label menu Akun/Masuk, pesan newsletter, teks konfirmasi & berhenti langganan ditambahkan ke `SiteTexts` (CMS > Tema & teks > Teks). Ikon akun di navbar tetap diatur dari editor header (centang "Tampilkan ikon akun"); tautannya otomatis ke `/akun` atau `/masuk`.

### Hosting (Hostinger shared hosting): cron, antrean, SMTP

Satu cron menjalankan semuanya. Di hPanel > Advanced > **Cron Jobs**, pilih "Custom" dan isi (sesuaikan path PHP & folder proyek):

```
* * * * * /usr/bin/php /home/u123456789/domains/neoskara.id/neoskara/artisan schedule:run >> /dev/null 2>&1
```

`routes/console.php` lalu menjalankan tiap menit: `neoskara:send-scheduled-campaigns` (mulai kampanye terjadwal, lanjutkan yang macet) dan `queue:work database --stop-when-empty --max-time=50` (berhenti sendiri sebelum menit berikutnya; `withoutOverlapping`). Email verifikasi/reset/konfirmasi juga lewat antrean, jadi **tanpa cron email tidak terkirim**. Kampanye dikirim bertahap: `NEWSLETTER_BATCH_SIZE` (bawaan 20) email per `NEWSLETTER_BATCH_DELAY` (bawaan 60) detik ≈ 1.200/jam; sesuaikan dengan batas kirim paket email Hostinger.

`.env` production (email di domain sendiri, dibuat di hPanel > Emails):

```
QUEUE_CONNECTION=database
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=halo@neoskara.id
MAIL_PASSWORD=...           # password kotak email, hanya di .env server
MAIL_FROM_ADDRESS=halo@neoskara.id
MAIL_FROM_NAME="Neoskara"
APP_URL=https://neoskara.id # dipakai untuk tautan di email
```

Supaya email promo tidak masuk spam: aktifkan SPF, DKIM, dan DMARC domain di hPanel (Emails > DNS/Deliverability) sebelum kampanye pertama.

### Cara uji di lokal

`MAIL_MAILER=log`: semua email ditulis ke `storage/logs/laravel.log` (cari "Subject:" dan salin tautannya). Antrean: `composer run dev` sudah menjalankan worker; atau sekali jalan `php artisan queue:work --stop-when-empty`, atau tiru cron hosting dengan `php artisan schedule:run`. Alur cepat: daftar di `/daftar` → buka tautan verifikasi dari log → akun muncul di CMS > Pelanggan dan Daftar email → buat kampanye di CMS > Kampanye email → Kirim tes → Kirim ke pelanggan → `php artisan schedule:run`.

### Belum dikerjakan / perlu keputusan

- **2FA admin tetap wajib sebelum go-live** (Tahap 3 poin 3); login admin masih password saja.
- ~~Riwayat pesanan, alamat, dan keranjang di halaman akun~~ → Tahap 4 (bagian 16); daftar pesanan asli menunggu Tahap 5. Ganti email sendiri dari halaman akun belum ada (perlu verifikasi ulang).
- ~~Login sosial (Google) dan login tanpa password tidak dibuat.~~ Arah berubah: dibuat di Tahap 4b atas permintaan Hanif (lihat bagian 17).
- Pelacakan buka/klik email sengaja tidak dibuat (butuh piksel pelacak & persetujuan tambahan); hasil kampanye hanya terkirim/gagal. Kirim ulang ke yang gagal belum ada.
- Bounce/complaint dari server email belum dibaca otomatis (Hostinger SMTP tidak punya webhook); alamat yang memantul berhentikan manual di Daftar email.
- Kebijakan privasi (halaman statis) perlu menyebut penggunaan email promo & hak hapus data; isinya dari Hanif (Tahap 8).
- Batas kirim email harian paket Hostinger perlu dicek; kalau daftar email besar, pertimbangkan layanan email massal (mis. Brevo/Mailgun) di belakang `MAIL_MAILER` yang sama.

## 15. Catatan Tahap 3e (dasbor analisis, 28 Des 2026)

> Disebut Tahap 3e supaya tidak bentrok dengan "Tahap 3c" (editor visual) dan "Tahap 3d" (tema global). Nama branch tetap `tahap-3c-analitik`.

Analitik kunjungan dibangun sendiri, mirip Plausible: **tanpa cookie, tanpa skrip pihak ketiga, tanpa menyimpan IP**. Karena tidak ada cookie atau penyimpanan di perangkat pengunjung, tidak perlu banner persetujuan cookie.

| Route | Isi |
|---|---|
| `GET /admin/analisis` | Dasbor analisis (gate `access-admin`), menu "Analisis" di sidebar. Dasbor admin (`/admin`) menampilkan ringkasan 7 hari + tautan ke sini. |

### Yang dicatat (tabel `page_views`)

Satu baris per tampilan halaman: `path` (tanpa query string), `route_name`, `product_id` (halaman produk), `visitor_hash`, `referrer_host` (hanya situs luar, `www.` dibuang), `utm_source`/`utm_medium`/`utm_campaign` (huruf kecil, maks. 100 karakter), `device` (mobile/tablet/desktop dari user agent), `user_id` (pembeli yang login), `viewed_on` (tanggal WITA) dan `created_at` (WITA).

- **visitor_hash** = `sha256(garam harian + IP + user agent + tanggal)`; garam = HMAC dari APP_KEY + tanggal WITA (`App\Support\Analytics\VisitorHash`). Hash berganti setiap hari, jadi pengunjung tidak bisa dilacak antarhari, dan IP/user agent mentah tidak pernah disimpan. Catatan jujur: siapa pun yang memegang APP_KEY *secara teori* bisa menebak-cocokkan IP untuk satu hari tertentu (ruang IPv4 kecil); kalau ingin lebih ketat, garam bisa diganti angka acak harian yang dibuang tengah malam (butuh penyimpanan garam di cache/DB).
- **Pengunjung unik** = jumlah hash berbeda per hari, dijumlahkan untuk rentang. Orang yang sama di dua hari dihitung dua kali (sama seperti Plausible).

### Yang tidak dicatat

Middleware `TrackPageView` (grup `web`) mencatat di `terminate()` setelah respons terkirim, lewat Action `RecordPageView`, dibungkus try/catch (analitik tidak pernah merusak halaman). Tidak dicatat: selain GET; respons selain 2xx atau bukan `text/html`; `/admin/*`; request Livewire (`X-Livewire`, `/livewire*`); prefetch/prerender (`Sec-Purpose`/`Purpose`); bot, crawler, pratinjau tautan (WhatsApp, Facebook, dll.), browser headless, Lighthouse, user agent kosong; **admin yang login**; pratinjau CMS (`?pratinjau=1`, iframe editor); browser dengan **`DNT: 1` atau `Sec-GPC: 1`**; halaman yang alamatnya memuat token rahasia (reset password, verifikasi email, konfirmasi & berhenti langganan newsletter). Matikan semua lewat `ANALYTICS_ENABLED=false`.

### Dasbor

- Rentang: Hari ini, 7 hari, 30 hari (bawaan), 90 hari, 12 bulan, Pilih tanggal (maks. 400 hari). Semua batas hari dalam **WITA**; dibandingkan dengan periode sebelumnya yang sama panjang (% naik/turun).
- Angka: Pengunjung unik, Tampilan halaman, Halaman per kunjungan, Akun baru (non-admin), Pelanggan email baru (`confirmed_at` di rentang), Kampanye terkirim (mulai dikirim di rentang) + jumlah email terkirim.
- Grafik tren: SVG dirender server (tanpa JS/CDN), batang = tampilan, garis = pengunjung, satu sumbu. Per jam untuk Hari ini, per hari sampai 92 hari, per bulan di atasnya. Ada tooltip bawaan browser, legenda, dan tabel ("Lihat sebagai tabel") untuk pembaca layar.
- Tabel 10 teratas: Halaman, Produk paling dilihat (tautan ke edit produk), Sumber kunjungan ("Langsung / tidak diketahui" untuk tanpa referrer), Kampanye/UTM, Perangkat (porsi dari pengunjung unik).
- Logika di `App\Actions\Analytics\GetAnalyticsReport` (hasil `AnalyticsReport`, hanya nilai skalar karena `cache.serializable_classes = false`), di-cache 5 menit per rentang (`ANALYTICS_CACHE_SECONDS`). Agregasi `GROUP BY` di kolom `viewed_on` berindeks (indeks gabungan dengan hash, path, produk, referrer).
- Kartu "Data penjualan akan muncul setelah tahap checkout & Midtrans": belum ada tabel pesanan, tidak ada data penjualan palsu.

### Email kampanye

Tautan ke toko sendiri di email kampanye (produk, tombol, logo) otomatis diberi `utm_source=newsletter&utm_medium=email&utm_campaign={id}-{slug-nama}`, jadi kunjungan dari promo muncul di tabel Kampanye/UTM. Tautan ke situs lain dan tautan berhenti langganan tidak diubah.

### Masa simpan

`neoskara:prune-page-views` jalan setiap hari 03.15 WITA lewat `schedule:run` (cron Hostinger yang sama, bagian 14), menghapus baris lebih tua dari `ANALYTICS_RETENTION_DAYS` (bawaan 395 hari ≈ 13 bulan) bertahap per 5.000 baris.

### Cara uji di lokal

```
php artisan migrate
php artisan neoskara:demo-analytics --days=90 --fresh   # data contoh; menolak jalan di production
```

Buka `/admin/analisis`. Untuk mencoba pencatatan asli: buka toko di jendela private (tidak login admin), lalu muat ulang dasbor setelah 5 menit (cache) atau `php artisan cache:clear`. Browser dengan Do Not Track/GPC aktif (mis. Brave, Firefox mode ketat) memang tidak tercatat.

### Belum dikerjakan / sengaja tidak

- Realtime ("sedang online"), funnel/alur halaman, durasi kunjungan, dan bounce rate.
- Laporan penjualan, konversi, dan nilai keranjang menunggu Tahap 5–7 (pesanan & Midtrans).
- Lokasi/negara sengaja tidak dibuat (butuh database GeoIP dan memproses IP lebih jauh).
- Halaman yang di-prerender browser (Speculation Rules) lalu benar-benar dibuka tidak tercatat; jumlahnya kecil.
- Kalimat untuk kebijakan privasi (analitik tanpa cookie & tanpa IP, masa simpan 13 bulan) ditulis di halaman kebijakan privasi Tahap 8; belum dimasukkan ke `SiteTexts` karena belum ada tempat tampil yang pas.
- Kalau trafik besar (puluhan ribu tampilan/hari), pertimbangkan tabel ringkasan harian yang diisi job terjadwal, supaya dasbor tidak memindai baris mentah.

## 16. Catatan Tahap 4 (keranjang, alamat, riwayat pesanan, 28 Des 2026)

Branch `tahap-4-keranjang`. Livewire dicek: sudah versi 4.x terbaru (4.4.13), tidak ada pembaruan.

### Route

| Route | Halaman |
|---|---|
| `GET /keranjang` (`cart`) | Keranjang (tamu boleh): foto, nama, warna, ukuran, harga satuan, stepper jumlah, hapus, subtotal; kosong = ajakan belanja; tombol "Lanjut ke checkout" nonaktif + "Checkout segera hadir" |
| `GET /akun/alamat` (`account.addresses`) | Alamat tersimpan: tambah, ubah, hapus, jadikan utama (butuh masuk + email terverifikasi) |
| `GET /akun` | Ditambah: menu Profil/Alamat/Keranjang, **Riwayat pesanan** (kosong: "Belum ada pesanan"), ringkasan jumlah alamat |
| `GET /produk/{slug}` | Tombol "Tambah ke keranjang" aktif + stepper jumlah + panel "Ditambahkan ke keranjang" (Lihat keranjang / Checkout · Segera hadir / Lanjut belanja) |
| `GET /admin/pelanggan/{id}` | Ditambah: alamat pelanggan & isi keranjang saat ini (hanya dibaca) |
| `GET /admin/tampilan/tema` | Tab baru **Toko**: batas jumlah per produk |
| `GET /admin/analisis` | Tabel baru **Paling sering masuk keranjang** |

Perintah baru: `php artisan neoskara:prune-carts` (jalan otomatis 03.30 WITA lewat `schedule:run`, cron Hostinger yang sama di bagian 14).

### Keputusan

1. **Keranjang tidak menyimpan harga.** Browser hanya mengirim id varian + jumlah (`ProductShow::addToCart`, `CartPage::updateQuantity`); harga, harga coret, stok, dan status produk selalu dibaca ulang dari varian di `App\Actions\Cart\*` dan `GetCartContents`. Subtotal hanya dari baris yang masih bisa dibeli.
2. **Keranjang tamu = cookie `neoskara_cart`** berisi token acak 40 karakter, dienkripsi `EncryptCookies`, `httponly`, `SameSite=Lax`, `secure` di HTTPS (ikut `SESSION_SECURE_COOKIE`), umur 30 hari (`CART_GUEST_DAYS`) dan diperpanjang setiap keranjang diubah. Database hanya menyimpan **sha256 token**, jadi isi tabel `carts` tidak bisa dipakai membuka keranjang orang lain. Keranjang dibuat baru saat barang pertama masuk (bukan saat halaman dibuka).
3. **Satu keranjang per akun** (`carts.user_id` unique). Saat masuk atau daftar, listener `MergeGuestCartOnLogin` (event `Login`) menggabung keranjang tamu ke keranjang akun: jumlah varian yang sama dijumlah lalu dibatasi stok & batas per produk, varian yang tidak bisa dibeli lagi dibuang, keranjang tamu dihapus, cookie dihapus. Akun admin tidak ikut digabung. Gagal menggabung tidak menggagalkan login (dilaporkan ke log).
4. **Validasi di server** (`CartQuantityRules`): varian ada & tidak terhapus, produk aktif + sudah terbit + tidak terhapus, stok > 0 (varian habis ditolak), jumlah 1 sampai `min(stok, batas per produk)` **termasuk yang sudah di keranjang**, maks. 30 produk berbeda per keranjang (`CART_MAX_LINES`). Tambah ke keranjang dikunci per keranjang (`lockForUpdate`) supaya klik ganda tidak melewati batas. Rate limit 30 kali/menit per IP (`CART_ADD_PER_MINUTE`).
5. **Batas per produk** bawaan 10 (`CART_MAX_PER_ITEM`), bisa diganti admin di CMS > Tema & teks > **Toko** (1–99, draf & terbit seperti tema; disimpan di `site_settings` kunci `store`). Pesan batasnya bisa diubah di tab Teks.
6. **Stok tidak direservasi di keranjang.** Kalau stok turun di bawah jumlah di keranjang, halaman keranjang langsung menurunkan jumlahnya (`CapCartQuantities`) dan menampilkan pesan; varian yang habis/produk yang dinonaktifkan tetap tampil dengan label Habis/Tidak tersedia supaya pembeli tahu, tapi tidak dihitung di subtotal. Reservasi stok baru di Tahap 5 (PlaceOrder).
7. **Id dari browser selalu dicari di keranjang/alamat milik pengunjung ini** (anti-IDOR): `UpdateCartItem`/`RemoveCartItem` memfilter `cart_id`, alamat dicari lewat `$user->addresses()` lalu dicek `AddressPolicy`. `editingId` alamat dikunci (`#[Locked]`).
8. **Badge keranjang di navbar** (ikon tetap diatur dari editor header, centang "Tampilkan ikon keranjang") menampilkan total jumlah barang; Alpine memperbaruinya langsung lewat event Livewire `cart-updated`, tanpa komponen Livewire tambahan di setiap halaman. Di pratinjau CMS tautan & jumlahnya tiruan.
9. **Panel "Ditambahkan ke keranjang"**: bottom sheet di HP, panel kanan di layar lebar, `role=dialog` dengan fokus terkunci (`x-trap`), tutup dengan Esc/klik latar. `addToCart` memakai `#[Renderless]` dan mengembalikan data panel ke Alpine, jadi halaman produk tidak dirender ulang.
10. **Alamat**: label, nama penerima, **nomor HP Indonesia** (`App\Rules\IndonesianPhone`: 08xx/628xx/+628xx, 10–13 digit, disimpan `08…`; telepon rumah ditolak karena kurir butuh HP), provinsi, kota/kabupaten, kecamatan, kode pos 5 angka, alamat lengkap (10–500 karakter). Maks. **10 alamat** per akun. **Selalu tepat satu alamat utama**: alamat pertama otomatis utama, menjadikan alamat lain utama melepas yang lama (satu transaksi, baris dikunci), menghapus alamat utama memindahkan status utama ke alamat terbaru. **Provinsi/kota/kecamatan masih teks bebas**; `area_id` disiapkan untuk ID wilayah dari API ongkir di Tahap 5 (saat itu isian diganti pilihan wilayah dari API).
11. **Riwayat pesanan** di `/akun` (partial `livewire/account/partials/orders.blade.php`) selalu kosong sampai tabel pesanan dibuat di Tahap 5; tempat menyambungkannya ditandai komentar di partial itu. CMS pelanggan juga masih "Riwayat pesanan tampil setelah Tahap 5".
12. **Hapus akun** ikut menghapus keranjang dan alamat (foreign key cascade).
13. **Teks toko dari CMS**: judul & teks keranjang (kosong, subtotal, catatan ongkir, tombol checkout & label segera hadir, lanjut belanja, hapus, catatan habis/tidak tersedia), panel "ditambahkan ke keranjang" (judul, tombol), pesan batas per produk / stok kurang / jumlah disesuaikan, tombol "Pilih ukuran dulu", teks riwayat pesanan, dan teks halaman alamat (judul, pengantar, tombol tambah, kosong, batas jumlah, keterangan HP & alamat, label Utama) masuk `SiteTexts`; bawaannya di `lang/id/store.php`. Teks lama `store.product.cart_soon` dan `store.account.orders_soon` dihapus karena sudah tidak dipakai.
14. **Analitik**: `/keranjang` dicatat seperti halaman lain (path saja). **Semua halaman akun (`account`, `account.*`) tidak dicatat sama sekali**, karena pribadi. Setiap "tambah ke keranjang" yang berhasil dicatat di `cart_additions` (produk, varian, jumlah, tanggal WITA; **tanpa user, hash, atau IP**; admin dan DNT/GPC tidak dihitung) dan tampil di dasbor sebagai "Paling sering masuk keranjang". Ikut masa simpan analitik (dihapus `neoskara:prune-page-views`).
15. `User::isAdmin()` sekarang aman untuk akun yang baru dibuat (kolom `is_admin` belum terbaca dari database = bukan admin); sebelumnya bisa error di listener login setelah daftar.

### Belum dikerjakan / untuk Tahap 5

- **Checkout** (tombol masih nonaktif): `PlaceOrder` membaca `GetCartContents`, mengunci stok varian (`lockForUpdate`), membuat `orders` + `order_items` (snapshot), mereservasi stok, lalu mengosongkan keranjang. Baris Habis/Tidak tersedia harus memblokir checkout sampai dihapus.
- ~~Alamat dari API ongkir~~ → tidak jadi: Tahap 5 memakai kode pos sebagai kunci ongkir dan provinsi dari dropdown (bagian 18).
- **Riwayat pesanan asli** di `/akun` dan detail pelanggan CMS.
- Mini cart slide-over (opsional) tidak dibuat; panel "ditambahkan ke keranjang" + halaman keranjang penuh sudah ada.
- Admin belum bisa mengubah keranjang/alamat pelanggan (sengaja hanya dibaca).
- Nilai keranjang / konversi (keranjang → pesanan) di dasbor menunggu Tahap 5–6.

## 17. Catatan Tahap 4b (masuk dengan Google & kode email, 28 Des 2026)

Branch `tahap-4b-login-google` (dari `tahap-4-keranjang`). **Perubahan arah:** bagian 14 menyebut login Google dan login tanpa password tidak dibuat. Hanif minta halaman masuk seperti contoh toko Shopify (Masuk atau buat akun, tombol Google, satu kolom email), jadi keduanya dibuat sekarang. Masuk dengan password tetap ada.

### Route

| Route | Isi |
|---|---|
| `GET /masuk` (`login`) | Halaman masuk baru: "Masuk atau buat akun", tombol putih **Lanjutkan dengan Google** (hanya tampil kalau Google sudah diatur), pemisah "atau", satu kolom email + tombol panah, pemberitahuan "Dengan mendaftar, kamu juga akan menerima email drop baru dan promo Neoskara. Bisa berhenti kapan saja.", catatan "Dengan melanjutkan, Anda menyetujui Ketentuan Layanan kami", tautan kecil "Masuk dengan password". Langkah kedua: kolom kode 6 angka, kirim ulang kode, ganti email |
| `GET /masuk/password` (`login.password`) | Halaman masuk dengan password yang lama (tidak berubah, ditambah tautan kembali ke masuk dengan kode) |
| `POST /masuk/google` (`login.google`) | Mengalihkan ke Google. POST + CSRF supaya alur masuk tidak bisa dipicu lewat tautan dari situs lain. 404 kalau Google belum diatur |
| `GET /masuk/google/callback` (`login.google.callback`) | Balikan dari Google. 404 kalau Google belum diatur |
| `GET /halaman/ketentuan-layanan` | Kerangka halaman **Ketentuan Layanan** (dibuat migrasi, sudah terbit). **Isi sebenarnya harus ditulis lewat CMS > Halaman sebelum toko dibuka** |

`/daftar` tetap ada.

### Keputusan

1. **Kode masuk lewat email**: 6 angka acak (`random_int`), berlaku **10 menit** (`LOGIN_CODE_EXPIRE_MINUTES`), maks. **5 percobaan** per kode, lalu harus minta kode baru. Minta kode baru membatalkan kode lama. Database hanya menyimpan **HMAC-SHA256 (APP_KEY) dari email + kode** (`login_codes.code_hash`), dicek dengan `hash_equals`, sekali pakai (`consumed_at`). Percobaan salah tetap tercatat walau gagal (dihitung di dalam transaksi, error dilempar sesudahnya).
2. **Batas kirim**: 3 kode per email dan 10 kode per IP per 10 menit; cek kode 30 kali per IP per 10 menit (`config/auth.php` > `login_code`).
3. **Jawaban sama untuk semua email**: email terdaftar, belum terdaftar, atau akun admin sama-sama dibawa ke langkah kode dengan teks "Kalau alamatnya benar, kode 6 angka sudah kami kirim…". Akun admin **tidak dikirimi kode** dan tidak bisa masuk lewat kode.
4. **Email kode dikirim langsung, tidak lewat antrean**, karena di Hostinger antrean baru jalan tiap menit lewat cron sedangkan pembeli menunggu di layar. Kodenya ada di subjek email supaya terlihat di notifikasi HP.
5. **Kode benar = masuk; email baru = akun dibuat otomatis**: nama dari bagian depan email (`siti.rahma@…` → "Siti Rahma", bisa diganti di Akun saya), **email langsung terverifikasi** (kodenya membuktikan email itu miliknya, jadi email verifikasi tidak dikirim), **tanpa password**. Akun lama yang belum terverifikasi ikut ditandai terverifikasi. Pembeli tetap masuk ("remember me") di perangkat itu.
6. **Akun tanpa password**: di Akun saya bisa **membuat password** tanpa password lama; hapus akun dikonfirmasi dengan mengetik alamat email akun (bukan password).
7. **Google** (Laravel Socialite 5.x): **pemeriksaan `state` tetap aktif** (tidak `stateless()`), jadi balikan palsu ditolak. Akun dicocokkan lewat `google_id`, lalu lewat email **hanya kalau Google menyatakan emailnya terverifikasi** (`email_verified`). Akun yang sudah tertaut ke akun Google lain tidak diambil alih. Akun yang ditemukan lewat email ditautkan (`users.google_id`) dan emailnya ditandai terverifikasi. Akun baru memakai nama dari Google. Email akun di toko tidak diganti walau email di Google berubah. **Admin tidak pernah bisa masuk lewat Google** (admin tetap lewat `/admin/login`). Batal/gagal di Google kembali ke `/masuk` dengan pesan.
8. **Email promo otomatis untuk akun baru** (keputusan Hanif 2026-12-28, menggantikan centang "Kirimi saya email berita dan penawaran"; diambil setelah diberi tahu bahwa ini lebih lemah di mata UU PDP dan menaikkan risiko aduan/spam). Tidak ada lagi centang promo di `/masuk` maupun `/daftar`. Setiap **akun baru** (Google, kode email, atau `/daftar`) dicatat setuju (`marketing_consent_at` + IP) dan masuk Daftar email (`subscribed`, sumber `register`) begitu emailnya terbukti: Google & kode langsung, `/daftar` setelah verifikasi email (`AddConsentingCustomerToList`). Pemberitahuan jelas tampil tepat di bawah tombol masuk/daftar (`store.auth.auto_subscribe_notice`, bisa diubah di CMS). Batasannya: **akun lama tidak diubah** saat masuk (yang sudah berhenti berlangganan tidak pernah didaftarkan ulang), alamat yang pernah berhenti dari newsletter juga tidak didaftarkan ulang, dan admin tidak pernah didaftarkan. Tetap ada: pilihan promo di Akun saya, tautan berhenti di setiap email kampanye, dan double opt-in untuk form newsletter di footer serta alamat yang ditambahkan admin.
9. **Keranjang tamu** tetap digabung ke akun saat masuk lewat kode maupun Google (event `Login` yang sama, bagian 16).
10. **Teks dari CMS**: judul & pengantar halaman masuk, tombol Google, pemberitahuan email promo otomatis, catatan ketentuan (`:link` = tautan), teks tautan ketentuan, tautan masuk dengan password, dan teks "kode terkirim" masuk `SiteTexts`; bawaannya di `lang/id/store.php`. Teks "Masuk dengan password" mengikuti istilah "password" di seluruh toko (bisa diganti jadi "kata sandi" di CMS).
11. Kode yang sudah lewat lebih dari sehari dihapus otomatis (`model:prune` untuk `LoginCode`, 03.45 WITA lewat `schedule:run`).

### Cara membuat OAuth client Google (sekali, oleh Hanif)

1. Buka [Google Cloud Console](https://console.cloud.google.com/), buat project (mis. "Neoskara").
2. **APIs & Services > OAuth consent screen** (Google Auth Platform > Branding): tipe **External**, nama aplikasi "Neoskara", email dukungan, logo (opsional), domain `neoskara.id`, tautan kebijakan privasi & **ketentuan layanan** (`https://neoskara.id/halaman/ketentuan-layanan`). Scope cukup bawaan: `openid`, `email`, `profile`. Setelah siap, **Publish app** (status "In production"); selama masih "Testing" hanya akun yang didaftarkan sebagai test user yang bisa masuk.
3. **APIs & Services > Credentials > Create credentials > OAuth client ID**, tipe **Web application**.
   - **Authorized JavaScript origins**: `http://127.0.0.1:8000` (lokal) dan `https://neoskara.id` (production).
   - **Authorized redirect URIs**: `http://127.0.0.1:8000/masuk/google/callback` (lokal) dan `https://neoskara.id/masuk/google/callback` (production). Harus sama persis (http/https, www atau tidak, tanpa garis miring di akhir).
4. Salin **Client ID** dan **Client secret** ke `.env` (lokal dan server), **jangan di-commit**:
   ```
   GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=xxxx
   GOOGLE_REDIRECT_URI="${APP_URL}/masuk/google/callback"
   ```
   `APP_URL` harus sama dengan alamat yang dipakai di browser (lokal `http://127.0.0.1:8000`, production `https://neoskara.id`). Lalu `php artisan config:clear` (atau `config:cache` di server).
5. Tombol "Lanjutkan dengan Google" muncul otomatis setelah Client ID & secret terisi.

### Cara uji di lokal

Dengan `MAIL_MAILER=log`, kode masuk ada di `storage/logs/laravel.log` (baris `Subject: 123456 adalah kode masuk…`).

### Belum dikerjakan / perlu keputusan

- Isi halaman **Ketentuan Layanan** (dan Kebijakan Privasi) masih kerangka; harus ditulis sebelum go-live.
- Mengubah email akun belum ada (sama seperti sebelumnya).
- Melepas tautan akun Google dari Akun saya belum ada (tidak perlu selama akun tetap bisa masuk lewat kode email).

## 18. Catatan Tahap 5 (checkout & pesanan, 28 Des 2026)

Branch `tahap-5-checkout` (dari `tahap-4b-login-google`). Pembayaran (Midtrans) tetap Tahap 6.

### Route

| Route | Isi |
|---|---|
| `GET /checkout` (`checkout`) | Butuh masuk + email terverifikasi (tamu dibawa ke `/masuk` lalu kembali ke sini; keranjang tamu digabung saat masuk). Pilih alamat (atau tambah alamat langsung di halaman), pilih layanan kurir (termurah dipilih otomatis), daftar barang, ringkasan subtotal + ongkir + total, tombol **Buat pesanan**. Keranjang kosong = kembali ke `/keranjang` |
| `GET /akun/pesanan/{nomor}` (`orders.show`) | Detail pesanan milik pembeli: status, batas waktu stok ditahan, barang (snapshot), ongkir & kurir, alamat. Tombol **Batalkan pesanan** selama belum dibayar. Pesanan akun lain = 403 |
| `GET /akun` | Riwayat pesanan asli (20 terbaru: nomor, tanggal, total, status) |
| `GET /keranjang` | Tombol "Lanjut ke checkout" aktif (nonaktif kalau ada barang Habis/Tidak tersedia) |
| `GET /produk/{slug}` | Tombol Checkout di panel "Ditambahkan ke keranjang" aktif |
| `GET /admin/pelanggan/{id}` | Daftar pesanan pelanggan (hanya dibaca) |

Perintah baru: `php artisan neoskara:release-expired-orders` (tiap 5 menit lewat `schedule:run`, cron Hostinger yang sama di bagian 14).

### Keputusan

1. **Checkout hanya untuk akun.** Masuk cukup dengan kode email (bagian 17), jadi tidak ada checkout tamu. Pesanan selalu punya `user_id`, alamat tersimpan, dan riwayat di akun. `orders.user_id` tetap nullable (`nullOnDelete`): hapus akun tidak menghapus pesanan; snapshot email, HP, dan alamat tetap ada.
2. **PlaceOrder** (`App\Actions\Checkout\PlaceOrder`): browser hanya mengirim id alamat, kunci layanan (`jne:reg`), dan total yang sedang tampil (`#[Locked]`). Ongkir diambil ulang dari server **sebelum** transaksi. Di dalam `DB::transaction()`: keranjang dikunci (klik ganda/dua tab menunggu lalu menemukan keranjang kosong), varian dikunci `lockForUpdate()` urut id, dicek bisa dibeli + stok cukup + batas per produk, subtotal & berat dihitung dari DB, total = subtotal + ongkir. **Kalau total itu beda dari total yang tampil** (harga/ongkir berubah, keranjang diubah di tab lain), pesanan ditolak dengan pesan "cek lagi totalnya"; angka dari browser tidak pernah dipakai menghitung. Lalu stok dikurangi (reservasi), `orders` + `order_items` (snapshot nama, warna, ukuran, SKU, harga, berat) + `order_status_histories` dibuat, keranjang dikosongkan. Satu barang bermasalah = seluruh pesanan batal, pesan per barang.
3. **Nomor pesanan** `NSK-YYYYMMDD-XXXXX` (tanggal WITA + 5 karakter acak tanpa 0/O/1/I/L), unik, dipakai juga sebagai `order_id` Midtrans di Tahap 6. Acak supaya jumlah pesanan tidak bisa ditebak.
4. **Reservasi stok** 24 jam (`CHECKOUT_RESERVATION_HOURS`, samakan dengan expiry Snap di Tahap 6). Stok kembali lewat `ReleaseOrderStock` saat pembeli membatalkan atau saat batas waktu lewat (job tiap 5 menit). Pesanan dikunci dan statusnya dibaca ulang, jadi batal + kedaluwarsa bersamaan tidak mengembalikan stok dua kali. **Tahap 6 wajib**: job kedaluwarsa cek status ke API Midtrans dulu (komentar di `ReleaseExpiredOrdersCommand`, docs/payment-flow.md bagian 5).
5. **Batas**: maks. 3 pesanan menunggu pembayaran per akun (`CHECKOUT_MAX_PENDING_ORDERS`, supaya satu akun tidak menahan banyak stok) dan 6 percobaan buat pesanan per menit per akun (`CHECKOUT_PLACE_PER_MINUTE`).
6. **State machine** di `App\Enums\OrderStatus::canTransitionTo()`; `Order::transitionTo()` menolak lompatan yang tidak sah dan selalu menulis riwayat (`actor`: `system`, `customer:<id>`, nanti `admin:<id>`).
7. **Ongkir di balik interface** `App\Shipping\ShippingProvider` (`rates(tujuan, berat gram, kurir, nilai barang)` → `ShippingQuote` berisi daftar `ShippingRate` + nama tujuan). `GetShippingRates` menyaring kurir yang diizinkan (`SHIPPING_COURIERS`, bawaan jne, jnt, sicepat, pos, anteraja), membuang harga 0 atau di atas `SHIPPING_MAX_PRICE`, mengurutkan dari termurah, dan menyimpan jawaban di cache 30 menit (`SHIPPING_CACHE_MINUTES`) supaya kuota API hemat. Asal: Barabai, kode pos 71311 (`SHIPPING_ORIGIN_POSTAL_CODE`). Berat = jumlah `weight_grams` varian × jumlah.
8. **Ongkir selalu asli (Biteship)**, keputusan Hanif 28 Des 2026: `SHIPPING_DRIVER` bawaan `biteship`. Selama `BITESHIP_API_KEY` kosong, checkout (juga di lokal) menampilkan "ongkir sedang tidak bisa dihitung" dan tidak membuat pesanan. `FakeShippingProvider` (tarif tiruan) hanya dipakai test lewat `phpunit.xml` dan otomatis ditolak di production. Kalau API ongkir gagal, checkout menampilkan pesan ramah dan tidak membuat pesanan.
9. Isian alamat dipindah ke partial `livewire/account/partials/address-fields.blade.php` (dipakai `/akun/alamat` dan checkout).
10. **Teks dari CMS**: judul checkout, tombol & catatan buat pesanan, catatan keranjang (perlu masuk / ada barang habis), catatan "pembayaran online segera hadir" di detail pesanan masuk `SiteTexts`. Teks lama `store.cart.checkout_soon*` dan `store.product.coming_soon` dihapus.

### Biteship (keputusan Hanif 28 Des 2026)

11. **Driver** `App\Shipping\Biteship\BiteshipShippingProvider` (`SHIPPING_DRIVER=biteship`). Cek ongkir `POST /v1/rates/couriers` **mode kode pos** (asal 71311 Barabai, `SHIPPING_ORIGIN_POSTAL_CODE`). Barang dikirim sebagai satu paket kategori `fashion` dengan berat total dan nilai = subtotal (tanpa asuransi/COD). Harga diambil dari `price` dan harus bilangan bulat. Kode 40001001/40001010 (kode pos tidak dikenal / tidak ada kurir) = "belum ada kurir", gangguan lain (kuota habis, 5xx, timeout 8 detik) = "ongkir sedang tidak bisa dihitung". API key hanya di `.env` (`BITESHIP_API_KEY`), dikirim di header `Authorization`, tidak pernah ke browser. Tanpa key, checkout menampilkan ongkir tidak tersedia.
12. **Form alamat seperti checkout Shopify** (permintaan Hanif 28 Des 2026, menggantikan pencarian wilayah Maps API yang sempat dibuat): label, nama penerima, alamat lengkap, kecamatan (opsional), kota/kabupaten (diketik), **provinsi dari dropdown** 38 provinsi (`App\Support\Provinces`, divalidasi `Rule::in`), **kode pos sebagai kunci ongkir**, nomor HP. Di pilihan kurir checkout tampil "Tujuan: Pandawan, Hulu Sungai Tengah, Kalimantan Selatan 71352" dari jawaban Biteship (`ShippingQuote::destinationLabel`), supaya pembeli tahu kalau kode posnya salah ketik. Akurasi mode kode pos "sedang" menurut Biteship (satu kode pos bisa mencakup dua kecamatan); cukup untuk ongkir.
13. Kolom `addresses.area_id` tidak dipakai (tetap ada dari Tahap 4).

### Cara menyalakan Biteship (sekali, oleh Hanif)

1. Daftar di [biteship.com](https://biteship.com), aktifkan kurir yang dipakai (JNE, J&T, SiCepat, POS, AnterAja) di menu Courier Integration.
2. Buat API key. Untuk uji aktifkan **Mode Testing** dulu (key `biteship_test.…`, tidak memakai kuota); untuk toko sungguhan pakai key `biteship_live.…`.
3. Isi `.env` (lokal dan server, **jangan di-commit**):
   ```
   SHIPPING_DRIVER=biteship
   BITESHIP_API_KEY=biteship_test.xxxx
   ```
4. `php artisan config:clear`, lalu buka `/checkout` dan cek tarif serta baris "Tujuan" masuk akal.

### Belum dikerjakan / menunggu

- Belum diuji ke API Biteship sungguhan (belum ada API key); test memakai jawaban tiruan sesuai dokumentasi. Kode kurir `pos` dan `anteraja` dicek ulang dengan daftar kurir di dashboard Biteship saat key sudah ada.
- Pesan pickup, resi otomatis, dan lacak paket lewat Biteship Order API (Tahap 7).
- **Pembayaran** (Tahap 6): tombol Bayar di detail pesanan, `payments`/`payment_events`, webhook, cek API sebelum kedaluwarsa.
- Voucher/diskon (`discount_amount` sudah ada, selalu 0).
- Halaman kelola pesanan admin, resi, email status pesanan (Tahap 7). Saat ini admin hanya melihat daftar pesanan di detail pelanggan.
- Belum dicek tampilan di browser sungguhan (test merender halaman, tapi belum dilihat di HP).

## 19. Catatan perbaikan UI (28 Des 2026)

Hasil pemeriksaan tampilan di desktop, tablet, dan HP. Branch `perbaikan-ui` (dari `tahap-5-checkout`).

1. **Menu navbar tidak lagi patah dua baris** (mis. "KOTA APAM"): label menu `whitespace-nowrap`, dan menu lengkap baru tampil mulai lebar `lg` (1024px). Di bawah itu (HP dan tablet) pakai tombol menu, karena jumlah dan panjang menu diatur dari CMS sehingga tidak bisa dijamin muat di 768px.
2. **Bulatan warna di halaman produk** punya bingkai lebih tegas dan celah warna latar di dalamnya, supaya warna yang sama dengan latar (hitam di tema gelap) tetap terlihat.
3. **Bar beli menempel di bawah layar HP/tablet** (`data-sticky-buy`, di bawah `lg`): muncul saat tombol "Tambah ke keranjang" utama tidak terlihat, disembunyikan saat footer terlihat, saat panel "ditambahkan ke keranjang" terbuka, dan saat produk habis. Kalau ukuran belum dipilih, tombolnya menggulir ke pilihan ukuran dan menampilkan pesan.

Belum dikerjakan, menunggu pilihan Hanif: urutan blok beranda (daftar produk sebelum banner, bisa jadi memang diatur di CMS), animasi muncul bagian "Dari Kota Apam" yang lambat, dan tanda geser pada pilihan kategori katalog di HP.

**Lanjutan (permintaan Hanif, 28 Des 2026):**

4. **Beranda dibuka dengan banner lebar.** Blok hero dengan posisi media "background" sekarang tampil sebagai banner setinggi layar: foto memenuhi lebar (foto kedua berdampingan mulai tablet), gradasi dari warna latar tema, teks di kiri bawah. Bawaan `HomeContent` memakai mode ini; urutan beranda di database lokal diubah jadi hero → marquee → products → dst. Titik fokus foto tetap diatur dari CMS.
5. **Bagian "Dari Kota Apam"** tidak lagi memakai kartu kotak dengan ilustrasi CSS warna-warni; diganti daftar bernomor (01–04) dengan garis atas yang menyala warna aksen saat disorot. Kolom `icon` di CMS masih ada tapi tidak digambar.
6. **Animasi halus**: teks banner naik bergantian dan foto pelan-pelan mendekat sekali saat halaman dibuka; animasi muncul `data-reveal` dipercepat (0,6 dtk) dan kartu dalam daftar muncul bergantian lewat `--reveal-delay`. Semua mati jika pengguna memilih kurangi gerakan (`prefers-reduced-motion`).

## 20. Revisi tampilan dari mockup Hanif (31 Des 2026)

Bahan: mockup web, dokumen "WEB UI NEOSKARA", logo, dan foto dari folder WEBSITE kiriman Hanif. Permintaannya bukan menyalin persis, tapi merapikan proporsi warna dan penempatan. Branch `revisi-tampilan` (dari `perbaikan-ui`).

**Arah warna berubah** dari streetwear gelap ke **putih sebagai dasar, hitam untuk bagian bercerita, merah sebagai aksen**. Supaya foto produk menonjol dan merah tidak ramai:
- Tema bawaan (`Theme::DEFAULT_COLORS`, `@theme` di `app.css`) jadi terang: latar #ffffff, teks #0a0a0a, aksen #d71920.
- Kelas `tone-dark` / `tone-light` menimpa variabel warna di dalam satu blok, jadi blok bisa hitam di halaman putih (dan sebaliknya) tanpa warna yang ditulis langsung. Pilihan latar blok di CMS bertambah "Hitam" dan "Putih".
- Merah dipakai untuk pita berjalan di atas header, tombol aksi, harga diskon, dan judul script About Us.

**Blok CMS baru** (semua bisa diubah dari editor halaman):
- `story`: cerita dengan judul script, paragraf, kalimat penutup, foto, dan tautan (About Us).
- `gallery`: galeri foto bergaya masonry, sampai 30 foto (Community / #NeoFCteam).
- `archive`: satu tema rilis dengan foto yang bisa digeser dan penjelasannya (Archive).
- `socials`: ikon media sosial "Find us" dan tombol WhatsApp mengambang. Tombol WhatsApp tersembunyi selama nomornya kosong; nomor 08… diubah ke 628….
- `marquee` dapat gaya "pita" (pita merah kecil dengan ikon emblem) selain gaya tulisan besar.

**Isi bawaan baru** (`HomeContent`):
- Header: pita merah NEOSKARA INDONESIA, menu Shop / About Us / Community / Archive di kiri, logo huruf di tengah, ikon cari/akun/keranjang di kanan. Dengan logo di tengah, menu lengkap baru tampil mulai `xl` supaya tidak bertabrakan dengan logo.
- Beranda: banner foto kampanye terbaru selebar layar dengan tombol "Shop here" (judul hero dikosongkan, h1 tetap ada untuk pembaca layar), lalu koleksi terbaru dengan tombol "Lihat semua produk" di tengah, lalu kampanye #SaveBorneo berlatar hitam. Blok marquee, komunitas, dan Kota Apam tetap tersedia sebagai templat.
- Footer hitam: Find us (Instagram, YouTube, Facebook, TikTok, Threads), langganan email, emblem, kolom Shop / Neoskara / Info.
- Halaman About Us, Community, dan Archive dibuat `SitePagesSeeder` kalau belum ada (halaman yang sudah ada tidak ditimpa). Teks Archive masih ringkas dan perlu dilengkapi Hanif dari CMS.

**Shop**: filter di kolom kiri (kategori, ukuran, warna, harga) yang menempel saat digulir; pencarian dan urutan di atas daftar produk 3 kolom. Di HP, kategori tetap berupa tombol yang bisa digeser (dengan pudar di kanan sebagai tanda) dan filter lain di laci.

Belum dikerjakan: nomor WhatsApp (menunggu Hanif), halaman Info (retur, pengiriman, cara pesan, panduan ukuran; tautannya masih `#`), form kontak dari dokumen mockup.

**Lanjutan 31 Des 2026 (mockup HOMEPAGE, SHOP, ABOUT US, COMMUNITY + katalog Volume 2):**
- Katalog **Parisj Van Borneo** (11 produk) dari folder katalog Hanif masuk lewat `PvbCatalogSeeder`, terpisah dari `CatalogSeeder` supaya test tetap memakai katalog kecil. Foto produk depan/belakang dipotong otomatis dari papan katalog (latar putih, 4:5) di `public/images/products/pvb/`, lalu foto model. Harga Rp299.000 sesuai mockup; stok (10 per ukuran), bahan, dan berat masih contoh. Topi memakai ukuran baru `ALL`. Kategori baru: Jersey & Polo, Topi. Koleksi `parisj-van-borneo`.
- Beranda: blok produk menampilkan 6 produk terbaru dalam 3 kolom tanpa tombol kategori (judul "PVB Collection"); nama produk di kartu huruf kapital.
- Shop: pencarian pindah ke dalam kolom filter di desktop; filter baru **Hanya yang tersedia** (`?tersedia=1`, `ProductFilter::$inStock`).
- Community: foto jadi petak rapat seukuran (5 kolom di desktop) dengan judul serif di bawahnya, lalu ajakan Instagram.
- **Warna CMS dan kolom isian diperbaiki.** Token `surface-deep` sejak awal dipakai sebagai latar kolom isian dan daftar di CMS ("sedikit lebih gelap dari latar" di tema gelap). Di tema terang nilainya sempat hitam, jadi input jadi hitam di atas putih. Sekarang `surface-deep` putih di tema terang dan hitam pekat di dalam `tone-dark`; pilihan latar blok "Gelap" otomatis memakai `tone-dark`. Kotak pemberitahuan memakai token baru `notice` (merah sangat tipis di tema terang, bara gelap di bagian gelap) menggantikan `bg-ember/60`. Logo CMS memakai wordmark hitam.
- **Foto lebih ringan + tempat foto saat memuat (31 Des 2026).** `ImageOptimizer` memperkecil setiap unggahan admin (produk, halaman, koleksi, kampanye) ke lebar maks 1600px, menyimpannya sebagai WebP (JPEG untuk foto kampanye email), memutar sesuai EXIF, dan membuat versi kecil `-640` untuk HP/kartu produk. Tanpa GD, berkas asli disimpan apa adanya. `PublicImage::srcset()` memakai versi kecil itu di kartu produk, galeri, arsip, foto blok, dan halaman produk; `PublicImage::delete()` ikut menghapus versi kecil. Foto lama dan aset bawaan: `php artisan neoskara:optimize-images` (aman diulang; sudah dijalankan untuk `public/images`). Selama foto dimuat, `.img-skeleton` menampilkan kotak berkilau pelan seukuran foto lalu foto muncul perlahan (mati kalau pengguna memilih kurangi gerakan).

## 21. Catatan Tahap 7 (kelola pesanan & email status, 31 Des 2026)

Branch `tahap-7-pesanan` (dari `seo-dasar`). **Dikerjakan sebelum Tahap 6 (Midtrans)**, jadi status "Dibayar" untuk sementara diisi manual oleh admin.

### Route

| Route | Isi |
|---|---|
| `GET /admin/pesanan` (`admin.orders.index`) | Daftar pesanan: filter status, cari nomor/nama (akun atau penerima)/email, terbaru dulu, 25 per halaman. Di bawahnya pengaturan **email ke pembeli** (centang per jenis email) |
| `GET /admin/pesanan/{nomor}` (`admin.orders.show`) | Detail: barang (snapshot + SKU), subtotal/ongkir/total/berat, alamat, kurir pilihan pembeli, resi + tautan lacak, kontak, riwayat status (waktu WITA, pelaku, catatan). Panel **Ubah status**: hanya status berikutnya yang sah, catatan opsional, kurir + nomor resi wajib untuk "Dikirim" |
| `GET /akun/pesanan` (`account.orders`) | Semua pesanan pembeli (10 per halaman, jumlah barang, total, resi) |
| `GET /akun/pesanan/{nomor}` (`orders.show`) | Ditambah: kotak **Pengiriman** (kurir, nomor resi, tombol Lacak paket) dan **Riwayat status** |
| `GET /akun` | Riwayat pesanan dipangkas ke 5 terbaru + tautan "Lihat semua pesanan" |
| `GET /admin/pelanggan/{id}` | Nomor pesanan jadi tautan ke detail pesanan CMS |

### Keputusan

1. **Satu service status: `App\Services\OrderStatusService::transition(order, status, actor, catatan, resi)`.** Admin (`ChangeOrderStatus`), pembeli (`CancelOrder` → `ReleaseOrderStock`), job kedaluwarsa, dan **nanti webhook Midtrans (Tahap 6, actor `midtrans`) wajib lewat sini**. Di dalam `DB::transaction()` pesanan dikunci `lockForUpdate()`, status dibaca ulang, dicek `OrderStatus::canTransitionTo()`; gagal = `InvalidOrderTransition` (admin melihat pesan "mungkin statusnya sudah berubah"). Jadi klik ganda, tab lama, atau webhook ganda tidak berefek dua kali. `Order::transitionTo()` tetap menulis riwayat tapi hanya dipanggil service.
2. **State machine tidak diubah**: menunggu pembayaran → dibayar → dikemas → dikirim → selesai; dibatalkan/kedaluwarsa hanya dari menunggu pembayaran; dana dikembalikan dari dibayar/dikemas. Admin tidak bisa memilih "Kedaluwarsa" (hanya sistem). Pesanan yang sudah dibayar tidak bisa "dibatalkan", pakai "Dana dikembalikan".
3. **Stok kembali** (varian dikunci urut id, sama dengan PlaceOrder) untuk dibatalkan, kedaluwarsa, **dan dana dikembalikan** (barang belum keluar gudang karena refund hanya sebelum dikirim). Karena status dibaca ulang di dalam kunci, stok tidak pernah dikembalikan dua kali. Saat dibayar, `stock_reserved_until` dikosongkan supaya job kedaluwarsa tidak menyentuhnya.
4. **"Dibayar" manual** sampai Midtrans ada; di CMS ada pengingat "tandai hanya setelah uang benar-benar masuk". Di Tahap 6 tombol ini bisa disembunyikan/dibatasi setelah webhook aktif.
5. **Resi**: kolom baru `orders.tracking_courier` + `tracking_number` (migrasi `2027_01_04_000001`, juga `refunded_at` dan indeks `created_at`). Wajib saat "Dikirim" (dicek di Action dan di service): kurir dari daftar `config('shipping.tracking_couriers')` (bawaan kurir pilihan pembeli), nomor 6–40 huruf/angka/tanda hubung, disimpan huruf besar. **Tautan lacak** satu pola untuk semua kurir: `SHIPPING_TRACKING_URL` (bawaan `https://cekresi.com/?noresi={number}`), bisa ditimpa per kurir di `shipping.tracking_urls`. Resi tidak bisa diubah setelah dikirim (belum ada form koreksi).
6. **Riwayat** memakai tabel `order_status_histories` yang sudah ada: status lama/baru, `actor` (`system`, `customer:<id>`, `admin:<id>`), catatan (`reason`, maks. 255), waktu. CMS menampilkan nama admin dan waktu WITA. **Catatan admin ikut tampil ke pembeli** di riwayat halaman pesanannya (diberi tahu di form).
7. **Email status** (`App\Mail\OrderStatusMail`, template `mail/order-status` gaya brand yang sama dengan email lain, Bahasa Indonesia, versi teks): pesanan diterima (dari PlaceOrder, dengan batas bayar), dibayar, dikirim (kurir, resi, tautan lacak), selesai, dibatalkan/kedaluwarsa. Dikemas dan dana dikembalikan tidak berkirim email. Lewat **antrean database** (`ShouldQueue`, `afterCommit`, 3 percobaan, jeda 1 dan 5 menit) yang dijalankan cron `schedule:run` (bagian 14).
8. **Email gagal tidak membatalkan status**: `OrderNotifier` dipanggil setelah transaksi selesai, semua error saat mengantrekan ditangkap dan dicatat `Log::error` (nomor pesanan, jenis email, pesan error). Gagal kirim di worker = job gagal di `failed_jobs` + log Laravel; pesanan tetap.
9. **Toggle email** di CMS > Pesanan (bawah daftar), disimpan di `site_settings` kunci `order_emails` dan langsung berlaku (tanpa draf; bukan bagian `SiteSetting::KEYS` supaya tidak ikut terbit/buang draf tema). Bawaan semua aktif.
10. **Akses**: CMS lewat gate `access-admin` + `OrderPolicy::manage`; pembeli hanya pesanannya sendiri (`OrderPolicy::view`, query lewat `$user->orders()`); pesanan orang lain = 403, nomor tidak dikenal = 404.

### Sebelum live (Hostinger)

- **Cron wajib** (bagian 14): `* * * * * php artisan schedule:run`. Tanpa cron, email status tidak terkirim dan pesanan tidak kedaluwarsa.
- **SMTP**: isi `MAIL_MAILER=smtp` dan kredensial kotak email domain di `.env` server (bagian 14), aktifkan SPF/DKIM/DMARC. Selama SMTP belum ada, job email gagal dan tercatat di `failed_jobs`; setelah SMTP benar bisa dikirim ulang dengan `php artisan queue:retry all`.
- Cek tautan lacak `cekresi.com` masih menerima `?noresi=`; kalau tidak, ganti `SHIPPING_TRACKING_URL` (atau per kurir).

### Belum dikerjakan / ditunda

- **Midtrans (Tahap 6)**: webhook memanggil `OrderStatusService::transition(..., OrderStatus::Paid, 'midtrans', ...)`; job kedaluwarsa cek API Midtrans dulu (komentar di `ReleaseExpiredOrdersCommand`).
- Resi otomatis / pesan pickup / pelacakan status lewat Biteship Order API.
- Koreksi resi setelah dikirim, catatan internal yang tidak terlihat pembeli, cetak label/invoice, ekspor CSV pesanan, laporan penjualan.
- Email ke admin saat ada pesanan baru.
- Teks halaman pesanan & email belum masuk `SiteTexts` (masih di `lang/id/*.php`).

## 22. 2FA admin (31 Des 2026)

Branch `tahap-7b-2fa-admin` (dari `tahap-7-pesanan`). Tidak bergantung pada email/SMTP.

Keputusan:
1. **Faktor kedua = aplikasi authenticator (TOTP, RFC 6238)**: Google Authenticator, Microsoft Authenticator, 2FAS, Authy, dll. Paket `pragmarx/google2fa` untuk kode, `bacon/bacon-qr-code` untuk QR SVG yang dibuat di server (rahasia tidak dikirim ke layanan QR luar). Kode ±30 detik diterima (jam HP meleset), kode yang sudah dipakai ditolak (`users.two_factor_last_step`).
2. **Wajib untuk semua admin.** Middleware `EnsureAdminTwoFactor` di semua route admin (juga dijalankan ulang Livewire di setiap request update). Admin yang belum memasang hanya bisa membuka `/admin/keamanan`; admin yang sudah memasang tapi sesinya belum lolos kode dikeluarkan.
3. **Login dua langkah.** `/admin/login` mengecek password tanpa login (`Auth::validate`), lalu sesi ditandai "menunggu kode" selama 5 menit dan admin diarahkan ke `/admin/login/kode`. Baru setelah kode benar `Auth::login` + regenerate session. Tanda "sudah lolos" di sesi terikat ke waktu aktivasi 2FA, jadi setelah reset/ganti HP sesi lain tidak lagi lolos.
4. **Admin lama (sudah ada di server) tidak terkunci**: login pertama setelah deploy tetap pakai password, lalu langsung diarahkan ke halaman pemasangan (pindai QR, ketik kode pertama). Pasang secepatnya setelah deploy, karena sampai dipasang password saja masih cukup untuk sampai ke halaman pemasangan.
5. **Pemulihan**: 8 kode cadangan sekali pakai (format `XXXX-XXXX-XXXX`, ditampilkan sekali, disimpan sebagai HMAC dengan APP_KEY). Dari `/admin/keamanan` admin bisa membuat kode cadangan baru atau ganti HP, keduanya butuh kode authenticator/kode cadangan yang sekarang. Jalan terakhir kalau HP dan kode cadangan hilang: `php artisan neoskara:admin-2fa-reset email-admin` dari terminal server (hPanel > SSH), yang menghapus authenticator, memutus semua sesi akun itu, lalu admin memasang ulang.
6. **Penyimpanan**: `two_factor_secret` dan `two_factor_recovery_codes` memakai cast `encrypted` (APP_KEY). **Jangan ganti APP_KEY di server**: kalau berubah, semua admin harus di-reset dengan perintah di atas.
7. **Pembatasan percobaan**: 5 kode salah/menit per akun, 20/menit per IP (login, ganti HP, buat kode baru); pemasangan 5/menit per akun+IP.
8. Test: `actingAs()` di `tests/TestCase.php` menganggap admin sudah lolos 2FA; test 2FA memakai `actingAsWithoutTwoFactor()`.

Deploy: `composer install --no-dev` (paket baru), `php artisan migrate --force`, build aset. Setelah deploy, Hanif login sekali dan memasang authenticator.
- **Halaman Catalog / lookbook (31 Des 2026).** Blok CMS baru `lookbook` (isi: kicker, judul, paragraf, slug koleksi, tombol) menampilkan setiap produk aktif dari satu koleksi sebagai "bab" bergaya majalah: foto model besar bernomor, foto produk depan/belakang di panel putih, warna, harga, tombol "Lihat produk", dan foto model lainnya; plus daftar isi bernomor. Isinya mengikuti koleksi (urutan pivot), jadi produk baru otomatis ikut. Aturan foto: dua foto pertama produk = foto produk, sisanya foto model. Latar bawaan hitam. Halaman `catalog` (`/halaman/catalog`) dibuat `SitePagesSeeder`, yang juga menambah tautan "Catalog" setelah "Shop" di menu header kalau belum ada (item lain tidak disentuh). Menu header dengan logo di tengah memakai huruf sedikit lebih kecil sampai layar 2xl supaya lima item tidak menabrak logo.
