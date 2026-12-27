<?php

declare(strict_types=1);

use App\Support\HomeContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_blocks', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 30);
            // id elemen untuk tautan menu (#shop, #saveborneo); unik supaya tautan tidak ambigu.
            $table->string('anchor', 40)->nullable()->unique();
            $table->json('settings');
            $table->json('content');
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_visible', 'sort_order']);
        });

        // Isi awal = beranda yang sebelumnya ditulis di kode, supaya tampilan tidak berubah setelah migrate.
        $now = now();
        foreach (HomeContent::defaultBlocks() as $index => $block) {
            DB::table('home_blocks')->insert([
                'type' => $block['type'],
                'anchor' => $block['anchor'],
                'settings' => json_encode((object) $block['settings'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'content' => json_encode($block['content'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'is_visible' => true,
                'sort_order' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('home_blocks');
    }
};
