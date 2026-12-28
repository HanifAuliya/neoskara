<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            // Dipakai juga sebagai order_id Midtrans (Tahap 6).
            $table->string('number', 32)->unique();
            // Hapus akun tidak boleh menghapus data transaksi; pesanan tetap ada dengan snapshot kontaknya.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email');
            $table->string('phone', 20);
            $table->string('status', 32);
            $table->unsignedBigInteger('subtotal_amount');
            $table->unsignedBigInteger('shipping_amount');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->unsignedInteger('weight_grams');
            $table->json('shipping_address');
            $table->string('shipping_provider', 32);
            $table->string('courier_code', 32);
            $table->string('courier_name', 80);
            $table->string('courier_service', 64);
            $table->string('courier_service_name', 120);
            $table->string('courier_etd', 40)->nullable();
            $table->timestamp('stock_reserved_until')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['user_id', 'created_at']);
            // Untuk job pelepasan stok.
            $table->index(['status', 'stock_reserved_until']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            // Varian di-soft delete, jadi rujukan ini tetap ada; null hanya kalau varian dihapus permanen.
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot saat dibeli: perubahan produk nanti tidak mengubah pesanan lama.
            $table->string('product_name');
            $table->string('color_name');
            $table->string('size_code', 20);
            $table->string('sku');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('line_total');
            $table->unsignedInteger('weight_grams');
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            // system, customer:<id>, admin:<id>
            $table->string('actor', 40);
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
