<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // Bukti persetujuan email promo (UU PDP) saat daftar; baru masuk daftar email setelah email terverifikasi.
            $table->timestamp('marketing_consent_at')->nullable()->after('is_admin');
            $table->string('marketing_consent_ip', 45)->nullable()->after('marketing_consent_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['marketing_consent_at', 'marketing_consent_ip']);
        });
    }
};
