<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LayananAntarBandara extends Model
{
    protected $table = 'layanan_antar_bandara';

    protected $fillable = [
        'nama_layanan',
        'bandara',
        'lokasi_jemput',
        'lokasi_tujuan',
        'jenis_kendaraan',
        'waktu_penjemputan',
        'harga',
        'kapasitas'
    ];

    protected $casts = [
        'waktu_penjemputan' => 'datetime',
        'harga' => 'decimal:2',
    ];

    public function detailPesanan()
    {
        return $this->morphMany(DetailPesanan::class, 'layanan');
    }
}
