# Plan Website Neoskara

> Sumber kebenaran (source of truth) untuk pengembangan website Neoskara.
> Simpan di root `D:\neoskara\PLAN.md` supaya Claude di proyek ini dan Claude di VS Code mengikuti rencana yang sama.
> Bagian bertanda **[KEPUTUSAN]** masih menunggu persetujuan Hanif.

Status: draf v0.6 · 2026-12-28 · Tahap 0–3 selesai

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
3. **2FA admin belum dibuat**, dicatat sebagai lanjutan (rencana: TOTP + kode cadangan, wajib untuk semua admin sebelum go-live).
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
