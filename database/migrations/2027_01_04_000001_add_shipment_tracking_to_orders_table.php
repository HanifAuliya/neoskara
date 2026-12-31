<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tahap 7: nomor resi diisi admin saat pesanan dikirim. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            // Kurir yang benar-benar membawa paket; bisa beda dari kurir yang dipilih pembeli di checkout.
            $table->string('tracking_courier', 32)->nullable()->after('courier_etd');
            $table->string('tracking_number', 60)->nullable()->after('tracking_courier');
            $table->timestamp('refunded_at')->nullable()->after('cancelled_at');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['created_at']);
            $table->dropColumn(['tracking_courier', 'tracking_number', 'refunded_at']);
        });
    }
};
