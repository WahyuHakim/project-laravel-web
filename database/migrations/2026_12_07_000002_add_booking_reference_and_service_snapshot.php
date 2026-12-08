<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('kode_booking', 32)->nullable()->unique();
        });

        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->json('rincian_layanan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->dropColumn('rincian_layanan');
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropUnique(['kode_booking']);
            $table->dropColumn('kode_booking');
        });
    }
};
