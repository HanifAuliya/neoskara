<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 255)->index();
            // HMAC-SHA256 dari email + kode (kunci APP_KEY); kode 6 angka tidak pernah disimpan mentah.
            $table->char('code_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            // Pilihan centang email promo saat kode diminta; baru berlaku setelah kode benar.
            $table->boolean('marketing_consent')->default(false);
            $table->string('consent_ip', 45)->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_codes');
    }
};
