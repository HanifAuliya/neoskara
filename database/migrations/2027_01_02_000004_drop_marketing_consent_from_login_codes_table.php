<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Persetujuan promo tidak lagi dicentang di halaman masuk; akun baru otomatis masuk daftar email. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_codes', function (Blueprint $table): void {
            $table->dropColumn(['marketing_consent', 'consent_ip']);
        });
    }

    public function down(): void
    {
        Schema::table('login_codes', function (Blueprint $table): void {
            $table->boolean('marketing_consent')->default(false);
            $table->string('consent_ip', 45)->nullable();
        });
    }
};
