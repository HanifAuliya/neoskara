<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Jenis blok halaman dan isi awal beranda. Blok disimpan per halaman di tabel `pages`
 * (draf & versi terbit) dan diatur lewat editor visual di CMS (/admin/beranda, /admin/halaman).
 *
 * Setiap blok punya:
 * - `id`       kunci acak, untuk memilih & mengurutkan di editor
 * - `type`     jenis blok, menentukan view di resources/views/home/blocks/
 * - `anchor`   id untuk tautan menu (#shop, #saveborneo, ...)
 * - `visible`  tampil atau disembunyikan
 * - `settings` tata letak dari preset (lihat BlockLayout)
 * - `content`  teks, tautan, dan foto. Setiap foto punya `focus` (titik fokus, lihat ImageFocus)
 *
 * Isian per jenis blok dijelaskan di BlockSchema. `defaultBlocks()` adalah isi awal
 * yang dimasukkan migration ke database, dan dipakai sebagai templat saat admin menambah blok.
 *
 * @phpstan-type Block array{id: string, type: string, anchor: string|null, visible: bool, settings: array<string, string>, content: array<string, mixed>}
 * @phpstan-type DefaultBlock array{type: string, anchor: string|null, settings: array<string, string>, content: array<string, mixed>}
 */
final class HomeContent
{
    /** Jenis blok yang punya view; blok lain diabaikan supaya data CMS yang salah tidak merusak halaman. */
    public const array BLOCK_TYPES = [
        'hero', 'marquee', 'products', 'campaign', 'community', 'hometown', 'newsletter', 'section',
        'story', 'gallery', 'archive', 'lookbook', 'socials',
        'announcement', 'navbar', 'footer_links', 'footer_bottom',
    ];

    /**
     * Isi awal header (sebelumnya ditulis langsung di components/navbar.blade.php).
     *
     * @return list<DefaultBlock>
     */
    public static function defaultHeaderBlocks(): array
    {
        return [
            [
                'type' => 'marquee',
                'anchor' => null,
                'settings' => ['border' => 'none'],
                'content' => [
                    'items' => ['Neoskara Indonesia'],
                    'style' => 'ribbon',
                    'icon' => ['src' => 'images/brand/emblem-white.png', 'alt' => '', 'caption' => '', 'focus' => '50% 50%'],
                ],
            ],
            [
                'type' => 'navbar',
                'anchor' => null,
                'settings' => ['logo_position' => 'center', 'menu_position' => 'left'],
                'content' => [
                    'logo' => ['src' => 'images/brand/wordmark-black.png', 'alt' => 'Neoskara Indonesia, beranda', 'caption' => '', 'focus' => '50% 50%'],
                    'items' => [
                        ['label' => 'Shop', 'href' => '/shop', 'visible' => true, 'children' => []],
                        ['label' => 'Catalog', 'href' => '/halaman/catalog', 'visible' => true, 'children' => []],
                        ['label' => 'About Us', 'href' => '/halaman/about-us', 'visible' => true, 'children' => []],
                        ['label' => 'Community', 'href' => '/halaman/community', 'visible' => true, 'children' => []],
                        ['label' => 'Archive', 'href' => '/halaman/archive', 'visible' => true, 'children' => []],
                    ],
                    'show_search' => true,
                    'show_account' => true,
                    'show_cart' => true,
                ],
            ],
        ];
    }

    /**
     * Isi awal footer (sebelumnya ditulis langsung di components/footer.blade.php).
     *
     * @return list<DefaultBlock>
     */
    public static function defaultFooterBlocks(): array
    {
        return [
            [
                'type' => 'socials',
                'anchor' => null,
                'settings' => ['background' => 'black'],
                'content' => [
                    'title' => 'Find us',
                    'items' => [
                        ['platform' => 'instagram', 'href' => 'https://www.instagram.com/neoskara/'],
                        ['platform' => 'youtube', 'href' => 'https://youtube.com/@neoskara'],
                        ['platform' => 'facebook', 'href' => 'https://www.facebook.com/profile.php?id=61571488271182'],
                        ['platform' => 'tiktok', 'href' => 'https://www.tiktok.com/@neoskaraindonesia'],
                        ['platform' => 'threads', 'href' => 'https://www.threads.com/@neoskara'],
                    ],
                    'whatsapp' => '',
                    'whatsapp_message' => 'Halo Neoskara, saya mau tanya soal produk.',
                ],
            ],
            [
                'type' => 'newsletter',
                'anchor' => 'newsletter',
                'settings' => ['background' => 'black', 'border' => 'top'],
                'content' => [
                    'title' => 'Berlangganan email kami',
                    'text' => 'Kabar rilis, pre-order, dan promo terbaru langsung ke email pian.',
                ],
            ],
            [
                'type' => 'footer_links',
                'anchor' => null,
                'settings' => ['background' => 'black'],
                'content' => [
                    'logo' => ['src' => 'images/brand/emblem-white.png', 'alt' => 'Neoskara', 'caption' => '', 'focus' => '50% 50%'],
                    'address' => 'Neoskara Indonesia. Barabai, Hulu Sungai Tengah, Kalimantan Selatan.',
                    'columns' => [
                        ['title' => 'Shop', 'links' => [
                            ['kind' => 'link', 'label' => 'Semua produk', 'href' => '/shop'],
                            ['kind' => 'categories', 'label' => '', 'href' => ''],
                        ]],
                        ['title' => 'Neoskara', 'links' => [
                            ['kind' => 'link', 'label' => 'About Us', 'href' => '/halaman/about-us'],
                            ['kind' => 'link', 'label' => 'Community', 'href' => '/halaman/community'],
                            ['kind' => 'link', 'label' => 'Archive', 'href' => '/halaman/archive'],
                        ]],
                        ['title' => 'Info', 'links' => [
                            ['kind' => 'link', 'label' => 'Retur policy', 'href' => '#'],
                            ['kind' => 'link', 'label' => 'Shipping', 'href' => '#'],
                            ['kind' => 'link', 'label' => 'How to order', 'href' => '#'],
                            ['kind' => 'link', 'label' => 'Panduan ukuran', 'href' => '#'],
                        ]],
                    ],
                ],
            ],
            [
                'type' => 'footer_bottom',
                'anchor' => null,
                'settings' => ['background' => 'black'],
                'content' => ['left' => '© {tahun} Neoskara Indonesia', 'right' => 'Dari Barabai, Borneo'],
            ],
        ];
    }

    /**
     * Isi awal beranda sebelum diubah lewat CMS.
     *
     * @return list<DefaultBlock>
     */
    public static function defaultBlocks(): array
    {
        return [
            [
                'type' => 'hero',
                'anchor' => null,
                // Banner foto kampanye terbaru selebar layar dengan tombol di tengah (mockup Hanif, 31 Des 2026).
                'settings' => ['media_position' => 'background'],
                'content' => [
                    'kicker' => [],
                    'title' => '',
                    'title_outline' => '',
                    'lead' => '',
                    'primary' => ['label' => 'Shop here', 'href' => '/shop'],
                    'secondary' => ['label' => '', 'href' => ''],
                    'photos' => [
                        [
                            'src' => 'images/lookbook/kampanye-saveborneo.jpg',
                            'alt' => 'Dua model memakai kaos hitam kampanye #SaveBorneo, salah satunya memakai masker gas, di depan rumah kayu pada malam hari',
                            'caption' => '',
                            'focus' => '50% 32%',
                        ],
                    ],
                    'tag' => '',
                ],
            ],
            [
                'type' => 'products',
                'anchor' => 'shop',
                'settings' => [],
                'content' => [
                    'kicker' => 'Volume 2',
                    'title' => 'PVB Collection',
                    'note' => '',
                ],
            ],
            [
                'type' => 'campaign',
                'anchor' => 'saveborneo',
                'settings' => ['media_side' => 'right', 'background' => 'black'],
                'content' => [
                    'kicker' => ['Kampanye', 'Karhutla'],
                    'title' => 'Save Borneo',
                    'lines' => ['Help our forests', 'Help our land', 'Help our animals', 'Help our house', 'Help our people'],
                    'ask' => 'Do you not care about the',
                    'ask_highlight' => 'lungs of the world',
                    'ask_end' => 'today?',
                    'body' => 'Tema kali ini lahir dari karhutla, kebakaran hutan dan lahan yang hampir setiap kemarau menghanguskan hutan Kalimantan dan menyelimuti kota-kota kami dengan asap. Lewat kaos #SaveBorneo, kami ingin lebih banyak orang ikut peduli dan bersuara.',
                    'cta' => ['label' => 'Pre-order sekarang', 'href' => '/koleksi/saveborneo'],
                    'photo' => [
                        'src' => 'images/lookbook/kaos-saveborneo-hutan.jpg',
                        'alt' => 'Kaos #SaveBorneo tergantung di antara pohon-pohon yang hangus terbakar',
                        'caption' => 'Kaos #SaveBorneo',
                        'focus' => '50% 50%',
                    ],
                ],
            ],
        ];
    }

    /**
     * Templat blok baru: isi awal blok pertama dengan jenis itu, tanpa anchor (anchor harus unik),
     * tersembunyi dulu sampai admin selesai mengisinya.
     *
     * @return Block|null
     */
    public static function template(string $type): ?array
    {
        $defaults = [...self::defaultBlocks(), ...self::extraTemplates(), ...array_merge(...array_column(self::defaultPages(), 'blocks'))];

        foreach ($defaults as $block) {
            if ($block['type'] === $type) {
                return BlockSchema::normalizeBlock([...$block, 'anchor' => null, 'visible' => false]);
            }
        }

        return null;
    }

    /**
     * Halaman tambahan awal (About Us, Community, Archive), dibuat seeder kalau belum ada.
     *
     * @return list<array{slug: string, title: string, meta_description: string, blocks: list<DefaultBlock>}>
     */
    public static function defaultPages(): array
    {
        return [
            [
                'slug' => 'about-us',
                'title' => 'About Us',
                'meta_description' => 'Neoskara (NSKR), label streetwear dan sportswear dari Kalimantan yang berakar pada budaya lokal, komunitas, dan kepedulian lingkungan.',
                'blocks' => [
                    [
                        'type' => 'story',
                        'anchor' => null,
                        'settings' => [],
                        'content' => [
                            'title' => 'about us',
                            'body' => "Born in Kalimantan, Neoskara (NSKR) is an Indonesian streetwear and sportswear label rooted in local culture, community, and environmental awareness. Across everyday apparel and jerseys, we translate Indonesian heritage and narratives into graphic pieces built for daily wear.\n\nNeoskara stands as a platform to speak up and move together. Through campaigns like #SAVEBORNEO and #SAVEMERATUS alongside our @neofcteam community, we bring creativity, sport, and care for Indonesian issues into one shared movement.",
                            'closing' => 'Above all, #WeBelieve in those who never give up, in every aspect of life.',
                            'photo' => ['src' => 'images/lookbook/about-us.jpg', 'alt' => 'Kolase foto anggota Neoskara memakai produk Neoskara di jalanan Barabai', 'caption' => '', 'focus' => '50% 30%'],
                            'cta' => ['label' => '@neoskara', 'href' => 'https://www.instagram.com/neoskara/'],
                        ],
                    ],
                    ...array_values(array_filter(self::extraTemplates(), fn (array $block): bool => $block['type'] === 'hometown')),
                ],
            ],
            [
                'slug' => 'catalog',
                'title' => 'Catalog',
                'meta_description' => 'Lookbook Parisj Van Borneo: semua produk Neoskara Volume 2 dengan foto model dan foto produknya.',
                'blocks' => [
                    [
                        'type' => 'lookbook',
                        'anchor' => null,
                        'settings' => [],
                        'content' => [
                            'kicker' => 'Lookbook · Volume 2',
                            'title' => 'Parisj Van Borneo',
                            'lead' => 'Sebelas potong untuk malam-malam di kota kecil Kalimantan. Dipotret di jalanan Barabai, dipakai teman-teman sendiri.',
                            'collection' => 'parisj-van-borneo',
                            'cta' => ['label' => 'Belanja koleksi', 'href' => '/koleksi/parisj-van-borneo'],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'community',
                'title' => 'Community',
                'meta_description' => 'Foto pelanggan dan komunitas #NeoFCteam yang memakai Neoskara.',
                'blocks' => [
                    [
                        'type' => 'gallery',
                        'anchor' => null,
                        'settings' => [],
                        'content' => [
                            'kicker' => 'Community',
                            'title' => '#NeoFCteam',
                            'text' => 'Foto pelanggan dan teman-teman komunitas yang memakai Neoskara. Tag @neoskara di Instagram supaya fotomu bisa tampil di sini.',
                            'photos' => [
                                ['src' => 'images/community/neofcteam-01.jpg', 'alt' => 'Anggota komunitas memakai jersey putih bernomor 23 di depan gedung bercat biru', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-02.jpg', 'alt' => 'Pelanggan berhijab memakai hoodie hitam Neoskara di depan pintu kayu', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-03.jpg', 'alt' => 'Pelanggan berkacamata memakai kemeja hitam Neoskara, berswafoto di cermin', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-04.jpg', 'alt' => 'Pelanggan memakai kaos tanpa lengan hitam Neoskara di depan pintu biru', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-05.jpg', 'alt' => 'Pelari memakai kaos tanpa lengan Neoskara dengan nomor dada lomba', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-06.jpg', 'alt' => 'Pelanggan memakai kaos hitam Neoskara dan topi di bawah pohon', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-07.jpg', 'alt' => 'Pelanggan memakai hoodie zip hitam bergambar X dan topi Neoskara', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-08.jpg', 'alt' => 'Pelanggan memakai kaos hitam Neoskara duduk di tangga', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-09.jpg', 'alt' => 'Pelanggan memakai kaos merah Neoskara di pinggir lapangan', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/community/neofcteam-10.jpg', 'alt' => 'Pelanggan berhijab memakai kaos putih Neoskara sambil membaca buku di kafe', 'caption' => '', 'focus' => '50% 50%'],
                            ],
                            'cta' => ['label' => '@neoskara', 'href' => 'https://www.instagram.com/neoskara/'],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'archive',
                'title' => 'Archive',
                'meta_description' => 'Arsip tema perilisan Neoskara dari volume ke volume.',
                'blocks' => [
                    [
                        'type' => 'archive',
                        'anchor' => 'volume-1',
                        'settings' => [],
                        'content' => [
                            'label' => 'Volume 1',
                            'title' => 'Garuda Series',
                            'released' => '',
                            'body' => "Seri pertama Neoskara mengangkat Garuda, dilanjutkan Volume 1.2 Garudaism. Kaos Vol. 1 Garuda dirilis dalam tiga warna: putih, hitam, dan merah.\n\nCerita lengkap tema ini bisa ditulis dari CMS.",
                            'photos' => [
                                ['src' => 'images/archive/archive-1.jpg', 'alt' => 'Sampul Volume 1 Garuda dan Volume 1.2 Garudaism', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/archive/archive-2.jpg', 'alt' => 'Model memakai kaos dan jaket Vol. 1 Garuda warna putih, hitam, dan merah', 'caption' => '', 'focus' => '50% 50%'],
                            ],
                            'cta' => ['label' => '', 'href' => ''],
                        ],
                    ],
                    [
                        'type' => 'archive',
                        'anchor' => 'the-orange-cat',
                        'settings' => ['media_position' => 'right'],
                        'content' => [
                            'label' => 'Kolaborasi',
                            'title' => '#TheOrangeCat',
                            'released' => 'Neoskara × Kofdik',
                            'body' => "Rilis kolaborasi Neoskara bersama Kofdik dengan tema #TheOrangeCat.\n\nCerita lengkap tema ini bisa ditulis dari CMS.",
                            'photos' => [
                                ['src' => 'images/archive/archive-3.jpg', 'alt' => 'Sampul #TheOrangeCat dan logo kolaborasi', 'caption' => '', 'focus' => '50% 50%'],
                                ['src' => 'images/archive/archive-4.jpg', 'alt' => 'Tiga orang memakai jersey kolaborasi Neoskara x Kofdik di sebuah kafe', 'caption' => '', 'focus' => '50% 50%'],
                            ],
                            'cta' => ['label' => '', 'href' => ''],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Templat untuk jenis blok yang tidak ada di beranda awal.
     *
     * @return list<DefaultBlock>
     */
    public static function extraTemplates(): array
    {
        return [
            ...self::defaultHeaderBlocks(),
            ...self::defaultFooterBlocks(),
            [
                'type' => 'announcement',
                'anchor' => null,
                'settings' => ['background' => 'accent', 'text_color' => 'on-accent', 'align' => 'center'],
                'content' => ['text' => 'Open pre-order', 'highlight' => '#SAVEBORNEO', 'suffix' => 'now', 'href' => '/koleksi/saveborneo'],
            ],
            [
                'type' => 'marquee',
                'anchor' => null,
                'settings' => [],
                'content' => [
                    'items' => ['#SaveBorneo', 'Neoskara Indonesia', 'Barabai Kota Apam', 'Pre-order now', '#NeoFCteam', 'Murakata', 'Hulu Sungai Tengah'],
                ],
            ],
            [
                'type' => 'community',
                'anchor' => 'neofc',
                'settings' => ['media_side' => 'left'],
                'content' => [
                    'kicker' => 'Komunitas',
                    'title' => '#NeoFCteam',
                    'body_before' => 'Kami percaya pada',
                    'handles' => ['@neofcteam', '@neo.catalague'],
                    'body_after' => 'Neoskara bukan cuma baju, tapi juga teman main bola, nongkrong, dan berkarya bareng.',
                    'cta' => ['label' => 'Join community', 'href' => 'https://www.instagram.com/neoskara/'],
                ],
            ],
            [
                'type' => 'hometown',
                'anchor' => 'tentang',
                'settings' => [],
                'content' => [
                    'kicker' => 'Dari Kota Apam',
                    'statement' => 'Neoskara dibuat di Barabai, untuk anak muda Hulu Sungai Tengah yang bangga berasal dari Borneo.',
                    'highlights' => ['Barabai', 'Borneo'],
                    'cards' => [
                        [
                            'icon' => 'apam',
                            'label' => 'Kota Apam',
                            'title' => 'Apam Barabai',
                            'text' => 'Kue tradisional yang jadi kebanggaan Barabai, dicari orang sebagai oleh-oleh dari Hulu Sungai Tengah. Bersama pakasam, inilah rasa khas kampung halaman kami.',
                        ],
                        [
                            'icon' => 'meratus',
                            'label' => '1.894 mdpl',
                            'title' => 'Pegunungan Meratus',
                            'text' => 'Barabai berada di kaki Meratus. Puncak tertingginya, Gunung Halau-Halau, ada di wilayah HST. Hutan inilah yang ingin kami jaga.',
                        ],
                        [
                            'icon' => 'murakata',
                            'label' => 'Semboyan HST',
                            'title' => 'Murakata',
                            'text' => 'Mufakat, rakat, dan seiya sekata. Semangat bersepakat dan bergerak bareng, sama seperti komunitas yang kami bangun.',
                        ],
                        [
                            'icon' => 'sungai',
                            'label' => 'Sejak 24.12.1959',
                            'title' => 'Sungai Barabai',
                            'text' => 'Mengalir dari Meratus melewati kota, bersama Sungai Batang Alai. Udara sejuknya membuat HST dijuluki Bandung van Borneo.',
                        ],
                    ],
                    'points' => [
                        ['title' => 'Oversize fit', 'text' => 'Potongan longgar yang tetap rapi di badan.'],
                        ['title' => 'Sablon awet', 'text' => 'Tidak gampang retak setelah dicuci berkali-kali.'],
                        ['title' => 'Edisi terbatas', 'text' => 'Rilis dalam jumlah kecil lewat pre-order.'],
                    ],
                ],
            ],
            [
                'type' => 'section',
                'anchor' => null,
                'settings' => [],
                'content' => ['columns' => [
                    ['elements' => [
                        BlockSchema::newElement('heading'),
                        BlockSchema::newElement('paragraph'),
                        BlockSchema::newElement('button'),
                    ]],
                    ['elements' => [BlockSchema::newElement('photo')]],
                ]],
            ],
        ];
    }
}
