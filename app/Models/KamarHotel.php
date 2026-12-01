<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KamarHotel extends Model
{
    protected $table = 'kamar_hotel';

    protected $fillable = [
        'nama_hotel',
        'tipe_kamar',
        'fasilitas',
        'harga_per_malam',
        'stok_kamar'
    ];

    protected $casts = [
        'harga_per_malam' => 'decimal:2',
    ];

    public function detailPesanan()
    {
        return $this->morphMany(DetailPesanan::class, 'layanan');
    }
}
