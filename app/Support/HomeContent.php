<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HomeBlock;

/**
 * Isi beranda. Blok disimpan di tabel `home_blocks` dan diubah lewat editor beranda di CMS (/admin/beranda).
 *
 * Beranda disusun dari blok berurutan. Setiap blok punya:
 * - `type`     jenis blok, menentukan view di resources/views/home/blocks/
 * - `anchor`   id untuk tautan menu (#shop, #saveborneo, ...)
 * - `settings` tata letak yang bisa diatur admin: sisi foto (`media_side`)
 * - `content`  teks, tautan, dan foto. Setiap foto punya `focus` (titik fokus, lihat ImageFocus)
 *
 * Isian per jenis blok dijelaskan di HomeBlockSchema. `defaultBlocks()` adalah isi awal
 * yang dimasukkan migration ke database, dan dipakai sebagai templat saat admin menambah blok.
 *
 * @phpstan-type Block array{type: string, anchor: string|null, settings: array<string, string>, content: array<string, mixed>}
 */
final class HomeContent
{
    /** Jenis blok yang punya view; blok lain diabaikan supaya data CMS yang salah tidak merusak halaman. */
    public const array BLOCK_TYPES = ['hero', 'marquee', 'products', 'campaign', 'community', 'hometown', 'newsletter'];

    /**
     * @return array{text: string, highlight: string, href: string}
     */
    public static function announcement(): array
    {
        return [
            'text' => 'Open pre-order',
            'highlight' => '#SAVEBORNEO',
            'href' => '#saveborneo',
        ];
    }

    /**
     * @return list<array{label: string, href: string}>
     */
    public static function socials(): array
    {
        return [
            ['label' => 'Instagram @neoskara', 'href' => 'https://www.instagram.com/neoskara/'],
            ['label' => '@neofcteam', 'href' => 'https://www.instagram.com/neofcteam/'],
        ];
    }

    /**
     * Blok yang tampil di beranda, urut, sudah dirapikan sesuai skema.
     *
     * @return list<Block>
     */
    public static function blocks(): array
    {
        $blocks = HomeBlock::query()->visible()->ordered()->get()
            ->map(fn (HomeBlock $block): array => $block->toBlock())
            ->values()
            ->all();

        return self::onlyKnownTypes($blocks);
    }

    /**
     * Isi awal beranda sebelum diubah lewat CMS.
     *
     * @return list<Block>
     */
    public static function defaultBlocks(): array
    {
        $blocks = [
            [
                'type' => 'hero',
                'anchor' => null,
                'settings' => ['media_side' => 'right'],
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

        return self::onlyKnownTypes($blocks);
    }

    /**
     * Templat blok baru: isi awal blok pertama dengan jenis itu, tanpa anchor (anchor harus unik).
     *
     * @return Block|null
     */
    public static function template(string $type): ?array
    {
        foreach (self::defaultBlocks() as $block) {
            if ($block['type'] === $type) {
                return [...$block, 'anchor' => null];
            }
        }

        return null;
    }

    /**
     * Data dari CMS jenis bloknya tidak dijamin valid; blok tanpa view dibuang.
     *
     * @param  list<Block>  $blocks
     * @return list<Block>
     */
    public static function onlyKnownTypes(array $blocks): array
    {
        return array_values(array_filter(
            $blocks,
            static fn (array $block): bool => in_array($block['type'], self::BLOCK_TYPES, true),
        ));
    }
}
