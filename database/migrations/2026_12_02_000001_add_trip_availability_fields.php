<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kamar_hotel', function (Blueprint $table) {
            $table->string('lokasi')->nullable();
            $table->date('tanggal_check_in')->nullable();
            $table->date('tanggal_check_out')->nullable();
            $table->boolean('tersedia')->default(true);
        });

        foreach (['tiket_pesawat', 'tiket_kereta', 'tiket_bus'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->boolean('tersedia')->default(true);
            });
        }
    }

    public function down(): void
    {
        Schema::table('kamar_hotel', function (Blueprint $table) {
            $table->dropColumn(['lokasi', 'tanggal_check_in', 'tanggal_check_out', 'tersedia']);
        });

        foreach (['tiket_pesawat', 'tiket_kereta', 'tiket_bus'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('tersedia');
            });
        }
    }
};
