<?php

declare(strict_types=1);

use App\Enums\PageKind;
use App\Models\Page;
use App\Support\BlockSchema;
use App\Support\HomeContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Halaman situs (beranda, halaman tambahan, header, footer) dengan draf & versi terbit.
 * Blok beranda dari tabel home_blocks dipindahkan ke sini, lalu tabel lama dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20)->default(PageKind::Page->value);
            $table->string('slug', 80)->unique();
            $table->string('title', 120);
            $table->string('meta_description', 300)->nullable();
            // Daftar blok; bentuknya dijelaskan di HomeContent dan BlockSchema.
            $table->json('draft');
            // null = belum pernah diterbitkan (halaman tidak tampil untuk pengunjung).
            $table->json('published')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index('kind');
        });

        $homeBlocks = Schema::hasTable('home_blocks')
            ? DB::table('home_blocks')->orderBy('sort_order')->orderBy('id')->get()->map(fn (object $row): array => [
                'type' => $row->type,
                'anchor' => $row->anchor,
                'visible' => (bool) $row->is_visible,
                'settings' => json_decode((string) $row->settings, true) ?: [],
                'content' => json_decode((string) $row->content, true) ?: [],
            ])->all()
            : HomeContent::defaultBlocks();

        $now = now();
        $pages = [
            [PageKind::Page, Page::HOME_SLUG, 'Beranda', $homeBlocks],
            [PageKind::Header, Page::HEADER_SLUG, 'Header', HomeContent::defaultHeaderBlocks()],
            [PageKind::Footer, Page::FOOTER_SLUG, 'Footer', HomeContent::defaultFooterBlocks()],
        ];

        foreach ($pages as [$kind, $slug, $title, $blocks]) {
            $json = json_encode(BlockSchema::normalizeList($blocks), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            DB::table('pages')->insert([
                'kind' => $kind->value,
                'slug' => $slug,
                'title' => $title,
                'draft' => $json,
                'published' => $json,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::dropIfExists('home_blocks');
    }

    public function down(): void
    {
        Schema::create('home_blocks', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 30);
            $table->string('anchor', 40)->nullable()->unique();
            $table->json('settings');
            $table->json('content');
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $home = DB::table('pages')->where('slug', Page::HOME_SLUG)->first();
        $blocks = $home === null ? [] : (json_decode((string) ($home->published ?? $home->draft), true) ?: []);
        $now = now();
        foreach (array_values($blocks) as $index => $block) {
            DB::table('home_blocks')->insert([
                'type' => $block['type'],
                'anchor' => $block['anchor'],
                'settings' => json_encode((object) $block['settings'], JSON_THROW_ON_ERROR),
                'content' => json_encode($block['content'], JSON_THROW_ON_ERROR),
                'is_visible' => $block['visible'],
                'sort_order' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::dropIfExists('pages');
    }
};
