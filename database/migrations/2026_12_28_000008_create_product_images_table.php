<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // Null = foto berlaku untuk semua warna.
            $table->foreignId('color_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path');
            $table->string('alt');
            // Titik fokus "X% Y%", divalidasi lewat App\Support\ImageFocus saat ditampilkan.
            $table->string('focus', 9)->default('50% 50%');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
