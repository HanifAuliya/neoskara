<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('subject', 150);
            $table->string('preheader', 200)->nullable();
            $table->string('heading', 150);
            $table->text('body');
            $table->string('hero_image_path')->nullable();
            $table->string('hero_image_alt')->nullable();
            $table->json('product_ids');
            $table->string('button_text', 60)->nullable();
            $table->string('button_url', 500)->nullable();
            $table->string('status', 20)->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            // Diisi setelah daftar penerima selesai dicatat; sebelum itu kampanye tidak boleh dianggap selesai.
            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('campaign_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_campaign_id')->constrained()->cascadeOnDelete();
            // Data pribadi ikut terhapus bersama pelanggannya; jumlah terkirim tetap ada di email_campaigns.
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->timestamp('sent_at')->nullable();
            $table->string('error', 255)->nullable();
            $table->timestamps();

            // Satu penerima satu kali per kampanye, walau job diulang.
            $table->unique(['email_campaign_id', 'subscriber_id']);
            $table->index(['email_campaign_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_recipients');
        Schema::dropIfExists('email_campaigns');
    }
};
