<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiketKereta extends Model
{
    protected $table = 'tiket_kereta';

    protected $fillable = [
        'nama_kereta',
        'stasiun_asal',
        'stasiun_tujuan',
        'waktu_berangkat',
        'harga',
        'stok_kursi'
    ];

    protected $casts = [
        'waktu_berangkat' => 'datetime',
        'harga' => 'decimal:2',
    ];

    public function detailPesanan()
    {
        return $this->morphMany(DetailPesanan::class, 'layanan');
    }
}
