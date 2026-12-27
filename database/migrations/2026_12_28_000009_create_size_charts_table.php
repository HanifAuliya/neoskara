<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('size_charts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('size_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('chest_cm')->nullable();
            $table->unsignedSmallInteger('waist_cm')->nullable();
            $table->unsignedSmallInteger('length_cm')->nullable();
            $table->unsignedSmallInteger('sleeve_cm')->nullable();
            $table->timestamps();

            $table->unique(['category_id', 'size_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('size_charts');
    }
};
