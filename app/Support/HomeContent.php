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
                'type' => 'announcement',
                'anchor' => null,
                'settings' => ['background' => 'accent', 'text_color' => 'on-accent', 'align' => 'center'],
                'content' => ['text' => 'Open pre-order', 'highlight' => '#SAVEBORNEO', 'suffix' => 'now', 'href' => '/#saveborneo'],
            ],
            [
                'type' => 'navbar',
                'anchor' => null,
                'settings' => [],
                'content' => [
                    'logo' => ['src' => 'images/brand/logo.png', 'alt' => 'Neoskara Indonesia, beranda', 'caption' => '', 'focus' => '50% 50%'],
                    'items' => [
                        ['label' => 'Shop', 'href' => '/shop', 'visible' => true, 'children' => []],
                        ['label' => '#SaveBorneo', 'href' => '/koleksi/saveborneo', 'visible' => true, 'children' => []],
                        ['label' => 'NeoFC', 'href' => '/#neofc', 'visible' => true, 'children' => []],
                        ['label' => 'Kota Apam', 'href' => '/#tentang', 'visible' => true, 'children' => []],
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
                'type' => 'footer_links',
                'anchor' => null,
                'settings' => ['background' => 'deep'],
                'content' => [
                    'logo' => ['src' => 'images/brand/logo-white.png', 'alt' => 'Neoskara', 'caption' => '', 'focus' => '50% 50%'],
                    'address' => 'Neoskara Indonesia. Barabai, Hulu Sungai Tengah, Kalimantan Selatan.',
                    'columns' => [
                        ['title' => 'Shop', 'links' => [
                            ['kind' => 'link', 'label' => 'Semua produk', 'href' => '/shop'],
                            ['kind' => 'categories', 'label' => '', 'href' => ''],
                            ['kind' => 'link', 'label' => '#SaveBorneo', 'href' => '/koleksi/saveborneo'],
                            ['kind' => 'link', 'label' => 'NeoFC', 'href' => '/#neofc'],
                        ]],
                        ['title' => 'Bantuan', 'links' => [
                            ['kind' => 'link', 'label' => 'Panduan ukuran', 'href' => '#'],
                            ['kind' => 'link', 'label' => 'Cara pre-order', 'href' => '#'],
                            ['kind' => 'link', 'label' => 'Pengiriman', 'href' => '#'],
                            ['kind' => 'link', 'label' => 'Retur', 'href' => '#'],
                        ]],
                        ['title' => 'Ikuti', 'links' => [
                            ['kind' => 'link', 'label' => 'Instagram @neoskara', 'href' => 'https://www.instagram.com/neoskara/', 'new_tab' => true],
                            ['kind' => 'link', 'label' => '@neofcteam', 'href' => 'https://www.instagram.com/neofcteam/', 'new_tab' => true],
                        ]],
                    ],
                ],
            ],
            [
                'type' => 'footer_bottom',
                'anchor' => null,
                'settings' => ['background' => 'deep'],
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
                // Banner lebar dengan foto penuh sebagai pembuka beranda (permintaan Hanif, 28 Des 2026).
                'settings' => ['media_position' => 'background'],
                'content' => [
                    'kicker' => ['Barabai', 'Hulu Sungai Tengah', 'Borneo'],
                    'title' => 'Neoskara',
                    'title_outline' => 'Indonesia',
                    'lead' => 'Pakaian harian dari Barabai, Kota Apam di kaki Pegunungan Meratus. Potongan oversize, sablon bersih, dan cerita yang kami pakai dengan bangga.',
                    'primary' => ['label' => 'Belanja sekarang', 'href' => '#shop'],
                    'secondary' => ['label' => 'Pre-order #SaveBorneo', 'href' => '#saveborneo'],
                    'photos' => [
                        [
                            'src' => 'images/lookbook/hoodie-zip-nskr.jpg',
                            'alt' => 'Model memakai hoodie zip hitam Neoskara dengan logo X besar, berdiri di depan kafe pada malam hari',
                            'caption' => 'Hoodie Zip NSKR',
                            'focus' => '50% 50%',
                        ],
                        [
                            'src' => 'images/lookbook/kaos-neoskara-indonesia.jpg',
                            'alt' => 'Model memakai kaos hitam bertuliskan Neoskara Indonesia dan celana pendek bergaris',
                            'caption' => 'Kaos Neoskara Indonesia',
                            'focus' => '50% 50%',
                        ],
                    ],
                    'tag' => 'ネオスカラ — 001',
                ],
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
                'type' => 'products',
                'anchor' => 'shop',
                'settings' => [],
                'content' => [
                    'kicker' => 'Koleksi',
                    'title' => 'Shop',
                    'note' => 'Harga masih contoh sampai produk resmi dirilis.',
                ],
            ],
            [
                'type' => 'campaign',
                'anchor' => 'saveborneo',
                'settings' => ['media_side' => 'right'],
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
                'type' => 'newsletter',
                'anchor' => 'newsletter',
                'settings' => [],
                'content' => [
                    'title' => 'Jangan sampai ketinggalan rilis',
                    'text' => 'Kabar pre-order dan drop terbaru langsung ke email pian.',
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
        $defaults = [...self::defaultBlocks(), ...self::extraTemplates()];

        foreach ($defaults as $block) {
            if ($block['type'] === $type) {
                return BlockSchema::normalizeBlock([...$block, 'anchor' => null, 'visible' => false]);
            }
        }

        return null;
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
