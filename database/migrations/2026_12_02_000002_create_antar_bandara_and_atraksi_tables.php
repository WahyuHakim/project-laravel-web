<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // layanan_antar_bandara: buat kalau belum ada, kalau sudah ada tambah kolom yang kurang
        if (! Schema::hasTable('layanan_antar_bandara')) {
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
                $table->boolean('tersedia')->default(true);
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('layanan_antar_bandara', 'tersedia')) {
            Schema::table('layanan_antar_bandara', function (Blueprint $table) {
                $table->boolean('tersedia')->default(true);
            });
        }

        // atraksi_wisata: buat kalau belum ada, kalau sudah ada ubah ke struktur baru
        if (! Schema::hasTable('atraksi_wisata')) {
            Schema::create('atraksi_wisata', function (Blueprint $table) {
                $table->id();
                $table->string('nama_atraksi');
                $table->string('lokasi');
                $table->text('deskripsi')->nullable();
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->decimal('harga_tiket', 12, 2);
                $table->unsignedInteger('stok_tiket');
                $table->boolean('tersedia')->default(true);
                $table->timestamps();
            });
        } else {
            Schema::table('atraksi_wisata', function (Blueprint $table) {
                if (! Schema::hasColumn('atraksi_wisata', 'tanggal_mulai')) {
                    $table->date('tanggal_mulai')->nullable();
                }
                if (! Schema::hasColumn('atraksi_wisata', 'tanggal_selesai')) {
                    $table->date('tanggal_selesai')->nullable();
                }
                if (! Schema::hasColumn('atraksi_wisata', 'tersedia')) {
                    $table->boolean('tersedia')->default(true);
                }
            });

            // Pindahkan data tanggal lama ke kolom baru, lalu buang kolom lama
            if (Schema::hasColumn('atraksi_wisata', 'tanggal_operasional')) {
                DB::table('atraksi_wisata')
                    ->whereNull('tanggal_mulai')
                    ->update(['tanggal_mulai' => DB::raw('tanggal_operasional')]);

                Schema::table('atraksi_wisata', function (Blueprint $table) {
                    $table->dropColumn('tanggal_operasional');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('atraksi_wisata', 'tanggal_mulai')) {
            Schema::table('atraksi_wisata', function (Blueprint $table) {
                $table->dropColumn(['tanggal_mulai', 'tanggal_selesai', 'tersedia']);
            });
        }

        if (! Schema::hasColumn('atraksi_wisata', 'tanggal_operasional')) {
            Schema::table('atraksi_wisata', function (Blueprint $table) {
                $table->date('tanggal_operasional')->nullable();
            });
        }

        if (Schema::hasColumn('layanan_antar_bandara', 'tersedia')) {
            Schema::table('layanan_antar_bandara', function (Blueprint $table) {
                $table->dropColumn('tersedia');
            });
        }
    }
};