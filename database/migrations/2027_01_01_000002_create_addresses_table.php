<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->string('recipient_name', 120);
            $table->string('phone', 20);
            // Teks bebas dulu; ID wilayah (area_id) diisi API ongkir di Tahap 5.
            $table->string('province', 80);
            $table->string('city', 80);
            $table->string('district', 80);
            $table->string('postal_code', 5);
            $table->string('street', 500);
            $table->string('area_id', 64)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
