# Rancangan Database — Neoskara

Status: v0.4 · 2026-12-28 · tabel katalog (Tahap 2), CMS (Tahap 3), akun & email (Tahap 3b), keranjang (Tahap 4), pesanan (Tahap 5) sudah dibuat · acuan untuk migration di Tahap 2–7 (lihat `PLAN.md`).

Asumsi: **MySQL 8.4** (sudah ada di Laragon). Semua tabel memakai `id` bigint auto increment dan `timestamps()` kecuali disebut lain.

## Konvensi

- **Uang**: `unsignedBigInteger`, satuan rupiah utuh. Nama kolom berakhiran `_amount` atau `price`.
- **Status**: kolom `string` yang di-cast ke PHP Enum (`OrderStatus`, `PaymentStatus`). Bukan kolom `enum` MySQL, supaya menambah status tidak perlu ubah skema.
- **Foreign key** selalu memakai `constrained()`; `cascadeOnDelete` hanya untuk data anak murni (gambar, item keranjang). Data transaksi (order, payment) **tidak pernah** ikut terhapus: pakai `restrictOnDelete`.
- **Soft delete** untuk produk & varian, supaya pesanan lama tetap bisa merujuknya.
- **Snapshot**: pesanan menyimpan salinan nama, harga, dan alamat saat dibeli. Perubahan produk/alamat nanti tidak mengubah pesanan lama.

## Katalog

### `categories`
| Kolom | Tipe | Catatan |
|---|---|---|
| name | string | Kaos, Kemeja, Jaket, … |
| slug | string unique | |
| parent_id | FK categories nullable | sub-kategori |
| sort_order | unsignedInteger | |

### `collections`
Koleksi/drop, mis. "Momohana".
| Kolom | Tipe | Catatan |
|---|---|---|
| name, slug (unique) | string | |
| description | text nullable | |
| banner_path | string nullable | |
| banner_alt, banner_focus | string nullable | teks alt & titik fokus banner (format `X% Y%`, lihat `ImageFocus`) |
| is_featured | boolean | tampil di beranda |
| released_at | timestamp nullable | untuk "Latest Drop" |

### `products`
| Kolom | Tipe | Catatan |
|---|---|---|
| category_id | FK | |
| name, slug (unique) | string | |
| description | text | |
| material, care_instructions | text nullable | |
| base_price | unsignedBigInteger | harga default varian |
| badge | string(40) nullable | label kartu, mis. "Pre-order"; diatur dari CMS |
| is_active | boolean | tampil di toko |
| published_at | timestamp nullable | |
| deleted_at | soft delete | |

### `collection_product` (pivot)
`collection_id`, `product_id`, `sort_order`. Unique (`collection_id`, `product_id`).

### `colors`
`name` (Hitam, Navy, …), `slug` unique (dipakai di query string filter `?warna[]=hitam`), `hex_code`, `sort_order`. Dipisah supaya filter warna konsisten.

### `sizes`
`code` unique (S, M, L, XL, XXL, ALL), `sort_order`. Dipisah supaya urutan ukuran benar di filter.

### `product_variants`
Satu baris = satu kombinasi warna × ukuran.
| Kolom | Tipe | Catatan |
|---|---|---|
| product_id | FK | |
| color_id, size_id | FK | |
| sku | string unique | |
| price | unsignedBigInteger | harga jual |
| compare_at_price | unsignedBigInteger nullable | harga coret |
| stock | unsignedInteger | stok fisik tersedia |
| weight_grams | unsignedInteger | untuk ongkir |
| deleted_at | soft delete | |

Unique (`product_id`, `color_id`, `size_id`). `stock` unsigned, jadi database ikut menolak stok minus.

### `product_images`
`product_id` (cascade), `color_id` nullable (foto per warna; null = semua warna), `path` (unggahan admin di disk `public` berawalan `uploads/`, aset bawaan relatif ke `public/`; lihat `App\Support\PublicImage`), `alt`, `focus` (titik fokus `X% Y%`), `sort_order`. Foto pertama = foto utama kartu, foto kedua = foto hover.

### `size_charts`
`category_id` nullable, `product_id` nullable (cascade), `size_id`, `chest_cm`, `waist_cm`, `length_cm`, `sleeve_cm` (nullable sesuai jenis; `waist_cm` untuk celana). Baris milik kategori (bawaan) atau milik satu produk; size chart produk menimpa size chart kategori. Unique (`category_id`, `size_id`) dan (`product_id`, `size_id`). Kolom yang kosong untuk semua ukuran tidak ditampilkan di tabel panduan ukuran.

### `pages`
Halaman yang disusun dari blok (editor visual CMS): `kind` string(20) (`page`, `header`, `footer`), `slug` string(80) unique (`beranda`, `_header`, `_footer`, atau slug halaman tambahan), `title` string(120), `meta_description` string(300) nullable, `draft` JSON (daftar blok yang sedang diedit), `published` JSON nullable (versi yang dilihat pengunjung; null = belum pernah terbit), `published_at`. Bentuk blok: `{id, type, anchor, visible, settings, content}`; isian per jenis di `App\Support\BlockSchema`, preset tata letak di `App\Support\BlockLayout`. Menggantikan `home_blocks` (dipindah oleh migration `create_pages_table`).

### `site_settings`
Pengaturan situs dari CMS: `key` string(40) unique (`theme`, `texts`, `store`), `draft` JSON, `published` JSON nullable, `published_at`. `theme` = warna hex, font, sudut, gaya tombol (`App\Support\Theme`); `texts` = teks toko yang diganti (`App\Support\SiteTexts`); `store` = aturan toko, saat ini `max_per_item` (batas jumlah per varian di keranjang, `App\Support\StoreSettings`; baris dibuat otomatis saat pertama dipakai). Diisi tema bawaan Neoskara oleh migration.

## Pengguna

### `users`
Bawaan Laravel + `is_admin` boolean (Tahap 3, tidak fillable; diubah lewat `php artisan neoskara:make-admin`). Tahap 3b: `marketing_consent_at` timestamp nullable dan `marketing_consent_ip` string(45) nullable, bukti persetujuan email promo saat daftar/di halaman akun (dikosongkan lagi saat berhenti langganan). `email_verified_at` dipakai (`MustVerifyEmail`). `phone` nullable menyusul di Tahap 4. Tabel role menyusul jika admin lebih dari satu jenis. Tahap 4b: `password` **nullable** (akun yang dibuat lewat kode email/Google belum punya password) dan `google_id` string(64) nullable unique (akun Google yang tertaut; disembunyikan dari serialisasi).

### `login_codes` (Tahap 4b)
Kode masuk 6 angka lewat email. `email` (index), `code_hash` char(64) = HMAC-SHA256 dengan APP_KEY dari `email|kode` (kode aslinya tidak disimpan), `attempts` tinyint (maks. 5), `expires_at` (index, 10 menit), `consumed_at` nullable (sekali pakai), `created_at`. Satu baris aktif per email (minta kode baru menghapus yang lama); baris yang lewat sehari dihapus `model:prune`. Kolom `marketing_consent` + `consent_ip` dihapus lagi 2026-12-28 (akun baru otomatis masuk daftar email, PLAN.md bagian 17 keputusan 8).

### `subscribers` (Tahap 3b)
Daftar email promo. Hanya status `subscribed` yang dikirimi kampanye.
| Kolom | Tipe | Catatan |
|---|---|---|
| email | string unique | huruf kecil |
| name | string(120) nullable | |
| user_id | FK users nullable unique, `nullOnDelete` | terhubung ke akun kalau daftar lewat akun / email sama |
| source | string(20) (`SubscriberSource`) | `register`, `newsletter`, `admin` |
| status | string(20) (`SubscriberStatus`), index | `pending` (belum konfirmasi), `subscribed`, `unsubscribed` |
| consent_at | timestamp nullable | waktu persetujuan berlaku (konfirmasi double opt-in / verifikasi email) |
| consent_ip | string(45) nullable | IP saat mengisi form / menyetujui |
| confirmation_sent_at | timestamp nullable | jeda kirim ulang email konfirmasi (10 menit) |
| confirmed_at, unsubscribed_at | timestamp nullable | |
| unsubscribe_token | string(64) unique | rahasia acak di tautan konfirmasi & berhenti langganan (URL juga bertanda tangan) |

Menghapus akun ikut menghapus baris subscriber-nya (dan `campaign_recipients`-nya lewat cascade).

### `email_campaigns` (Tahap 3b)
`name` (internal), `subject`, `preheader` nullable, `heading`, `body` text (teks biasa, paragraf dipisah baris kosong), `hero_image_path`/`hero_image_alt` nullable (unggahan `uploads/campaigns/`), `product_ids` JSON (maks. 6, urutan tampil), `button_text`/`button_url` nullable, `status` (`CampaignStatus`: `draft → scheduled → sending → sent`, `scheduled → draft` boleh), `scheduled_at` (WITA), `started_at`, `prepared_at` (daftar penerima selesai dicatat), `finished_at`, `recipients_count`, `sent_count`, `failed_count`, `created_by` FK users nullable. Index (`status`, `scheduled_at`).

### `campaign_recipients` (Tahap 3b)
`email_campaign_id` (cascade), `subscriber_id` (cascade), `status` (`RecipientStatus`: `pending`, `sending`, `sent`, `failed`, `skipped`), `sent_at`, `error` string(255) nullable. **Unique (`email_campaign_id`, `subscriber_id`)**: satu orang satu baris per kampanye walau job diulang; baris diklaim `pending → sending` dengan UPDATE bersyarat sebelum email dikirim, jadi tidak pernah dikirim dua kali.

### `addresses` (Tahap 4)
`user_id` (cascade), `label` string(40), `recipient_name` string(120), `phone` string(20) (disimpan `08…`), `province`/`city`/`district` string(80) **teks bebas** dulu, `postal_code` string(5), `street` string(500), `area_id` string(64) nullable (ID wilayah dari API ongkir, diisi Tahap 5), `is_default` boolean. Index (`user_id`, `is_default`). `user_id`, `area_id`, `is_default` tidak fillable (diatur Action). Maks. 10 alamat per akun, selalu tepat satu alamat utama.

## Keranjang

### `carts` (Tahap 4)
`user_id` nullable **unique** (satu keranjang per akun, cascade), `session_token` char(64) unique nullable (untuk tamu: **sha256** dari token acak 40 karakter di cookie `neoskara_cart`; token mentah tidak disimpan), `expires_at` nullable berindeks (keranjang tamu: 30 hari, diperpanjang setiap diubah; keranjang akun: null). Saat tamu login, keranjang tamu digabung ke keranjang user lalu dihapus. Keranjang tamu kedaluwarsa dihapus `neoskara:prune-carts`.

### `cart_items` (Tahap 4)
`cart_id` (cascade), `product_variant_id` (cascade), `quantity` unsignedSmallInteger. Unique (`cart_id`, `product_variant_id`).
Keranjang **tidak** menyimpan harga; harga selalu dibaca ulang dari varian. Stok tidak direservasi di keranjang (baru saat pesanan dibuat, Tahap 5).

### `cart_additions` (Tahap 4, analitik)
`product_id` (cascade), `product_variant_id` nullable (null on delete), `quantity` unsignedSmallInteger, `added_on` date (WITA), `created_at`. Index (`added_on`, `product_id`). Satu baris per "tambah ke keranjang" yang berhasil, **tanpa data pengunjung**; ikut masa simpan analitik (`neoskara:prune-page-views`).

## Pesanan

### `orders`
| Kolom | Tipe | Catatan |
|---|---|---|
| number | string unique | mis. `NSK-20261023-7KQ2M`, dipakai sebagai `order_id` Midtrans |
| user_id | FK nullable, `nullOnDelete` | checkout butuh akun; null hanya kalau akunnya sudah dihapus |
| email, phone | string | kontak pembeli |
| status | string (OrderStatus) | lihat state machine di `PLAN.md` |
| subtotal_amount | unsignedBigInteger | Σ order_items |
| shipping_amount | unsignedBigInteger | |
| discount_amount | unsignedBigInteger | default 0 |
| total_amount | unsignedBigInteger | subtotal + ongkir − diskon |
| shipping_address | json | snapshot alamat |
| weight_grams | unsignedInteger | Σ berat varian × jumlah |
| shipping_provider | string | `fake` sampai penyedia ongkir dipilih |
| courier_code, courier_name, courier_service, courier_service_name, courier_etd | string | layanan yang dipilih, harga dari server |
| stock_reserved_until | timestamp | batas reservasi stok |
| paid_at, shipped_at, completed_at, cancelled_at | timestamp nullable | |
| notes | text nullable | |

Index: `status`, `user_id`, (`status`, `stock_reserved_until`) untuk job pelepasan stok.

### `order_items`
`order_id` (restrict), `product_variant_id` & `product_id` (nullable, `nullOnDelete`; varian/produk di-soft delete jadi rujukan tetap ada), snapshot: `product_name`, `color_name`, `size_code`, `sku`, `unit_price`, `quantity`, `line_total`, `weight_grams`.

### `order_status_histories`
`order_id`, `from_status` (null untuk pesanan baru), `to_status`, `actor` (`system`, `customer:<id>`, `admin:<id>`), `reason` nullable, `created_at`. Riwayat setiap perubahan status untuk audit, hanya ditambah.

## Pembayaran

### `payments`
| Kolom | Tipe | Catatan |
|---|---|---|
| order_id | FK restrict | |
| gateway | string | `midtrans` |
| snap_token | string nullable | |
| transaction_id | string nullable unique | ID transaksi Midtrans |
| payment_type | string nullable | qris, bank_transfer, credit_card, … |
| amount | unsignedBigInteger | harus = orders.total_amount |
| status | string (PaymentStatus) | pending, paid, failed, expired, refunded |
| expires_at | timestamp nullable | |
| paid_at | timestamp nullable | |

### `payment_events`
Log mentah setiap notifikasi dari Midtrans, tidak pernah diubah.
| Kolom | Tipe | Catatan |
|---|---|---|
| payment_id | FK nullable | null jika order tidak ditemukan |
| order_number | string | dari payload |
| transaction_status, fraud_status, status_code | string | |
| gross_amount | string | disimpan apa adanya (format Midtrans, mis. `"150000.00"`) |
| signature_valid | boolean | |
| payload | json | |
| processed_at | timestamp nullable | |
| result | string | applied / ignored_duplicate / rejected_signature / amount_mismatch / … |

Unique (`order_number`, `transaction_status`, `status_code`) mencegah notifikasi identik diproses dua kali.

## Pengiriman

### `shipments`
`order_id`, `courier_code`, `courier_service`, `tracking_number` nullable, `shipped_at`, `delivered_at`, `cost_amount`.

## Lain-lain (tahap lanjut)

- `vouchers`, `voucher_redemptions` (diskon)
- `newsletter_subscribers` (`email` unique, `confirmed_at`)
- `testimonials` (Happy Customers), `lookbooks` + `lookbook_images`

## Relasi singkat

```
categories 1─n products n─n collections
products 1─n product_variants n─1 colors / sizes
products 1─n product_images
users 1─n addresses, orders; users 1─1 carts
users 1─1 subscribers 1─n campaign_recipients n─1 email_campaigns
carts 1─n cart_items n─1 product_variants
orders 1─n order_items, order_status_histories
orders 1─n payments 1─n payment_events
orders 1─1 shipments
```
