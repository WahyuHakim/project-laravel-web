<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('layanan_antar_bandara', function (Blueprint $table) {
            $table->id();
            $table->string('nama_layanan');
            $table->string('bandara');
            $table->string('lokasi_jemput');
            $table->string('lokasi_tujuan');
            $table->string('jenis_kendaraan');
            $table->dateTime('waktu_penjemputan');
            $table->decimal('harga', 12, 2);
            $table->unsignedInteger('kapasitas');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('layanan_antar_bandara');
    }
};
