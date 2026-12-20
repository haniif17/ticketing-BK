<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SOAL 2 - Manajemen Tipe Tiket
 * Tabel master untuk jenis tiket (Reguler, Premium, VIP, Early Bird, dll).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipe_tikets', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipe_tikets');
    }
};
