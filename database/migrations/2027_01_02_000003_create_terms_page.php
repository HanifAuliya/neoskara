<?php

declare(strict_types=1);

use App\Actions\Admin\Pages\EnsureTermsPage;
use Illuminate\Database\Migrations\Migration;

/** Kerangka halaman Ketentuan Layanan untuk tautan di halaman masuk (isi diganti lewat CMS). */
return new class extends Migration
{
    public function up(): void
    {
        app(EnsureTermsPage::class)->handle();
    }

    public function down(): void
    {
        // Sengaja kosong: halaman tidak dihapus karena bisa jadi sudah diisi admin.
    }
};
