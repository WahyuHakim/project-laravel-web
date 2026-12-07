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
