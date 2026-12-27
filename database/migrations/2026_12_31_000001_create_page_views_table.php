<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table): void {
            $table->id();
            $table->string('path', 255);
            $table->string('route_name', 100)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // sha256(garam harian + IP + user agent + tanggal); IP mentah tidak pernah disimpan.
            $table->char('visitor_hash', 64);
            $table->string('referrer_host', 255)->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('device', 10);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Tanggal WITA dari created_at, supaya laporan cukup GROUP BY kolom berindeks tanpa fungsi tanggal.
            $table->date('viewed_on');
            $table->timestamp('created_at')->index();

            $table->index(['viewed_on', 'visitor_hash']);
            $table->index(['viewed_on', 'path']);
            $table->index(['viewed_on', 'product_id']);
            $table->index(['viewed_on', 'referrer_host']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
