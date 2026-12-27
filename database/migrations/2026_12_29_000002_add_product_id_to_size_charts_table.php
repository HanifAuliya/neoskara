<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Size chart bisa milik kategori (bawaan) atau milik satu produk (menimpa bawaan kategori).
     */
    public function up(): void
    {
        Schema::table('size_charts', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->change();
            $table->foreignId('product_id')->nullable()->after('category_id')->constrained()->cascadeOnDelete();

            $table->unique(['product_id', 'size_id']);
        });
    }

    public function down(): void
    {
        Schema::table('size_charts', function (Blueprint $table): void {
            $table->dropUnique(['product_id', 'size_id']);
            $table->dropConstrainedForeignId('product_id');
        });
    }
};
