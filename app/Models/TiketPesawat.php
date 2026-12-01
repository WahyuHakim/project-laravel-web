<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiketPesawat extends Model
{
    protected $table = 'tiket_pesawat';

    protected $fillable = [
        'maskapai',
        'kode_penerbangan',
        'bandara_asal',
        'bandara_tujuan',
        'waktu_berangkat',
        'harga',
        'stok_kursi'
    ];

    protected $casts = [
        'waktu_berangkat' => 'datetime',
        'harga' => 'decimal:2',
    ];

    // Relasi dengan detail pesanan
    public function detailPesanan()
    {
        return $this->morphMany(DetailPesanan::class, 'layanan');
    }
}
