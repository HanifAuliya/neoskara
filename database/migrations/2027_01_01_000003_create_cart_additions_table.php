<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hitungan "tambah ke keranjang" per produk untuk dasbor analisis. Tanpa data pengunjung
     * (tanpa user, hash, IP): hanya produk, varian, jumlah, dan tanggal.
     */
    public function up(): void
    {
        Schema::create('cart_additions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('quantity');
            // Tanggal WITA, seperti page_views.viewed_on.
            $table->date('added_on');
            $table->timestamp('created_at');

            $table->index(['added_on', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_additions');
    }
};
