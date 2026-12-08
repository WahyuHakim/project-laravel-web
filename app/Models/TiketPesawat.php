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
        'stok_kursi',
        'tersedia',
    ];

    protected function casts(): array
    {
        return [
            'waktu_berangkat' => 'datetime',
            'harga' => 'decimal:2',
            'tersedia' => 'boolean',
        ];
    }
}
