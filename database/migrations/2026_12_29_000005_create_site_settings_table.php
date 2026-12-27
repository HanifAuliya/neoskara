<?php

declare(strict_types=1);

use App\Support\Theme;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan situs dari CMS dengan draf & versi terbit: `theme` (warna, font, radius, tombol)
 * dan `texts` (teks toko yang diganti). Diisi tema bawaan Neoskara supaya tampilan tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('draft');
            $table->json('published')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        foreach (['theme' => Theme::defaults(), 'texts' => new stdClass] as $key => $value) {
            $json = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            DB::table('site_settings')->insert([
                'key' => $key,
                'draft' => $json,
                'published' => $json,
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
