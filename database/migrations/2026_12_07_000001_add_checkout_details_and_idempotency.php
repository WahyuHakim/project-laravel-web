<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('checkout_token', 36)->nullable()->unique();
            $table->decimal('biaya_layanan', 12, 2)->default(0);
            $table->decimal('diskon_harga', 12, 2)->default(0);
        });

        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->string('layanan_nama')->nullable();
            $table->date('tanggal_check_in')->nullable();
            $table->date('tanggal_check_out')->nullable();
            $table->unsignedSmallInteger('jumlah_tamu')->default(1);
            $table->text('permintaan_khusus')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->dropColumn([
                'layanan_nama',
                'tanggal_check_in',
                'tanggal_check_out',
                'jumlah_tamu',
                'permintaan_khusus',
            ]);
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropUnique(['checkout_token']);
            $table->dropColumn(['checkout_token', 'biaya_layanan', 'diskon_harga']);
        });
    }
};
