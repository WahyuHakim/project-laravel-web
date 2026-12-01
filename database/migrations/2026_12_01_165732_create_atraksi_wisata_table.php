<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('atraksi_wisata', function (Blueprint $table) {
            $table->id();
            $table->string('nama_atraksi');
            $table->string('lokasi');
            $table->text('deskripsi')->nullable();
            $table->decimal('harga_tiket', 12, 2);
            $table->unsignedInteger('stok_tiket');
            $table->date('tanggal_operasional');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atraksi_wisata');
    }
};
